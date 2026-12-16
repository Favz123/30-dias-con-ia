<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../../app/bootstrap.php') ? __DIR__ . '/../../app/bootstrap.php' : __DIR__ . '/../app/bootstrap.php';
requiere_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('/admin/');
}
verificar_csrf();

$id = (int) ($_POST['id'] ?? 0);
$accion = (string) ($_POST['accion'] ?? '');
$volver = (string) ($_POST['volver'] ?? '/admin/');
if (!preg_match('#^/admin/[^\s]*$#', $volver) || str_starts_with($volver, '//')) {
    $volver = '/admin/';
}

/* ---------- Unir productos repetidos en uno solo ---------- */
if ($accion === 'unir') {
    $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($_POST['ids'] ?? ''))))));
    $pdo = db();
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $filas = $ids ? $pdo->prepare("SELECT * FROM productos WHERE id IN ($marcas) ORDER BY id") : null;
    $filas?->execute($ids);
    $filas = $filas ? array_map('normaliza_producto', $filas->fetchAll()) : [];
    $nombres = array_unique(array_map(fn ($f) => mb_strtolower(trim(preg_replace('/\s+/', ' ', $f['nombre']))), $filas));
    $categorias = array_unique(array_column($filas, 'categoria'));
    $disponibles = array_filter($filas, fn ($f) => $f['estado'] === 'disponible');
    if (count($filas) < 2 || count($filas) !== count($ids) || count($nombres) !== 1 || count($categorias) !== 1 || count($disponibles) !== count($filas)) {
        aviso('No se pudieron unir: revisa que sean el mismo producto y que estén disponibles.', 'error');
        redirigir($volver);
    }
    // Se queda el más antiguo (conserva su código, su foto y su lugar); los demás se borran.
    $queda = $filas[0];
    $total = min(CANTIDAD_MAXIMA, array_sum(array_map(fn ($f) => max(1, $f['cantidad']), $filas)));
    $pdo->beginTransaction();
    $apartadasUnidas = min($total, array_sum(array_column($filas, 'apartadas')));
    $vendidasUnidas = array_sum(array_column($filas, 'vendidas'));
    $costos = array_values(array_filter(array_column($filas, 'costo'), fn ($c) => $c !== null));
    $pdo->prepare('UPDATE productos SET cantidad = :c, apartadas = :ap, vendidas = :v, costo = :co, actualizado_en = :a WHERE id = :id')
        ->execute([':c' => $total, ':ap' => $apartadasUnidas, ':v' => $vendidasUnidas, ':co' => $costos[0] ?? null, ':a' => ahora(), ':id' => $queda['id']]);
    $borrar = $pdo->prepare('DELETE FROM productos WHERE id = :id');
    $quitarColecciones = $pdo->prepare('DELETE FROM producto_coleccion WHERE producto_id = :id');
    foreach (array_slice($filas, 1) as $f) {
        // Sus colecciones pasan al que se queda.
        $cols = array_unique(array_merge(colecciones_de_producto((int) $queda['id']), colecciones_de_producto((int) $f['id'])));
        guardar_colecciones_producto((int) $queda['id'], $cols);
        $quitarColecciones->execute([':id' => $f['id']]);
        $borrar->execute([':id' => $f['id']]);
    }
    $pdo->commit();
    foreach (array_slice($filas, 1) as $f) {
        if ($f['foto'] !== $queda['foto']) {
            borrar_foto($f['foto']);
        }
    }
    $codigos = implode(', ', array_column(array_slice($filas, 1), 'codigo'));
    aviso("Listo: {$queda['codigo']} ahora tiene $total piezas. Se quitaron $codigos.");
    redirigir($volver);
}

$st = db()->prepare('SELECT * FROM productos WHERE id = :id');
$st->execute([':id' => $id]);
$p = $st->fetch();
$p = $p ? normaliza_producto($p) : null;
if (!$p) {
    aviso('No se encontró el producto.', 'error');
    redirigir($volver);
}

$codigo = $p['codigo'];
$agotado = $p['estado'] === 'vendido';
// Piezas actuales: en la tienda (libres + apartadas), apartadas y vendidas en total.
$enTienda = piezas_en_tienda($p);
$apartadas = $agotado ? 0 : $p['apartadas'];
$libres = piezas_libres($p);
$vendidas = $p['vendidas'];
$dias = (int) cfg('dias_vendido', 3);
// Cuántas piezas mueven “Vendí” y “Llegó” (la cajita junto a los botones; 1 si no viene).
$n = max(1, min(CANTIDAD_MAXIMA, (int) ($_POST['piezas'] ?? 1)));

switch ($accion) {
    /* --- Los tres botones de estado: afectan a todas las piezas --- */
    case 'disponible':
        // Si estaba agotado por error, se deshace la venta de esas piezas.
        $cantidad = $agotado ? $p['cantidad'] : $enTienda;
        guardar_piezas($p, $cantidad, 0, $agotado ? $vendidas - $p['cantidad'] : $vendidas);
        $texto = "$codigo está disponible" . ($cantidad > 1 ? " ($cantidad piezas)." : '.');
        break;
    case 'apartado':
        $cantidad = $agotado ? $p['cantidad'] : $enTienda;
        guardar_piezas($p, $cantidad, $cantidad, $agotado ? $vendidas - $p['cantidad'] : $vendidas);
        $texto = $cantidad > 1
            ? "$codigo: las $cantidad piezas quedaron apartadas. Para apartar sólo una, usa “💖 Apartar 1”."
            : "$codigo quedó apartado. Los botones de Comprar y Apartar se desactivaron.";
        break;
    case 'vendido':
        if (!$agotado) {
            guardar_piezas($p, 0, 0, $vendidas + $enTienda);
        }
        $texto = "$codigo vendido 🎉 Se verá como “Agotado” $dias días.";
        break;

    /* --- Pieza por pieza --- */
    case 'vender_uno':
        // Se vendieron piezas libres (sin apartar). "piezas" dice cuántas (1 si no viene).
        if ($libres < 1) {
            aviso("$codigo no tiene piezas libres. Si pagaron una apartada, usa “Pagó 1 apartada”.", 'error');
            redirigir($volver);
        }
        if ($n > $libres) {
            aviso("$codigo sólo tiene $libres " . ($libres === 1 ? 'pieza libre' : 'piezas libres') . '. Revisa cuántas vendiste.', 'error');
            redirigir($volver);
        }
        guardar_piezas($p, $enTienda - $n, $apartadas, $vendidas + $n);
        $texto = $enTienda - $n > 0
            ? "$codigo: se " . ($n === 1 ? 'vendió 1' : "vendieron $n") . '. Quedan ' . ($enTienda - $n) . ($apartadas ? ' (' . texto_apartadas($apartadas) . ').' : '.')
            : "$codigo: se vendió la última pieza 🎉 Se verá como “Agotado” $dias días.";
        break;
    case 'apartar_uno':
        if ($libres < 1) {
            aviso("$codigo ya no tiene piezas libres para apartar.", 'error');
            redirigir($volver);
        }
        guardar_piezas($p, $enTienda, $apartadas + 1, $vendidas);
        $texto = "$codigo: " . texto_apartadas($apartadas + 1) . '. ' . ($libres - 1 > 0
            ? 'Siguen ' . ($libres - 1) . ' a la venta.'
            : 'Ya no quedan libres: en la tienda se ve “Apartado”.');
        break;
    case 'liberar_uno':
        // La clienta ya no lo quiso: la pieza vuelve a estar a la venta.
        if ($apartadas < 1) {
            aviso("$codigo no tiene piezas apartadas.", 'error');
            redirigir($volver);
        }
        guardar_piezas($p, $enTienda, $apartadas - 1, $vendidas);
        $texto = "$codigo: se liberó 1 apartada. Ahora hay " . ($libres + 1) . ' a la venta.';
        break;
    case 'pagar_apartada':
        // Pagaron (o se entregó) una pieza apartada: sale de la tienda y cuenta como vendida.
        if ($apartadas < 1) {
            aviso("$codigo no tiene piezas apartadas.", 'error');
            redirigir($volver);
        }
        guardar_piezas($p, $enTienda - 1, $apartadas - 1, $vendidas + 1);
        $texto = "$codigo: se vendió 1 apartada 🎉" . ($enTienda - 1 > 0 ? ' Quedan ' . ($enTienda - 1) . ' en la tienda.' : " Ya no quedan: se verá como “Agotado” $dias días.");
        break;
    case 'sumar_uno':
        // Llegaron piezas ("piezas" dice cuántas, 1 si no viene). Si estaba agotado, vuelve a estar disponible.
        if ($agotado) {
            guardar_piezas($p, $n, 0, $vendidas);
            $texto = "$codigo está disponible otra vez (" . ($n === 1 ? '1 pieza' : "$n piezas") . ').';
        } else {
            guardar_piezas($p, $enTienda + $n, $apartadas, $vendidas);
            $texto = "$codigo: ahora hay " . min(CANTIDAD_MAXIMA, $enTienda + $n) . ' piezas.';
        }
        break;
    case 'ocultar':
        // Vendido, pero se quita del catálogo de inmediato.
        if (!$agotado) {
            guardar_piezas($p, 0, 0, $vendidas + $enTienda);
        }
        db()->prepare("UPDATE productos SET vendido_en = :pasado, actualizado_en = :a WHERE id = :id")
            ->execute([':pasado' => '2000-01-01 00:00:00', ':a' => ahora(), ':id' => $id]);
        $texto = "$codigo se quitó del catálogo.";
        break;
    case 'costo':
        // Desde el inventario: costo de compra por pieza.
        $costo = leer_costo((string) ($_POST['costo'] ?? ''));
        if ($costo === null && trim((string) ($_POST['costo'] ?? '')) !== '') {
            aviso('Revisa el costo: escribe sólo el número, por ejemplo 85 o 18.50.', 'error');
            redirigir($volver);
        }
        db()->prepare('UPDATE productos SET costo = :c, actualizado_en = :a WHERE id = :id')
            ->execute([':c' => $costo, ':a' => ahora(), ':id' => $id]);
        $texto = $costo === null ? "$codigo: se quitó el costo." : "$codigo: costo de compra " . dinero($costo) . ' por pieza.';
        break;
    case 'borrar':
        db()->prepare('DELETE FROM productos WHERE id = :id')->execute([':id' => $id]);
        db()->prepare('DELETE FROM producto_coleccion WHERE producto_id = :id')->execute([':id' => $id]);
        borrar_foto($p['foto']);
        aviso("$codigo se borró.");
        redirigir($volver);
        // no break: redirigir() termina el script
    default:
        aviso('Acción no válida.', 'error');
        redirigir($volver);
}

aviso($texto);
redirigir($volver);
