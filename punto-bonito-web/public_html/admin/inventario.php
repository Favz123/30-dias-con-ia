<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../../app/bootstrap.php') ? __DIR__ . '/../../app/bootstrap.php' : __DIR__ . '/../app/bootstrap.php';
requiere_login();

/*
 * Inventario: piezas en la tienda, apartadas y vendidas de cada producto, con su costo de compra,
 * para ver cuánto se invirtió, cuánto se ha vendido y cuánto se gana (o se pierde).
 * Las cuentas usan el precio actual de cada producto.
 */
const VISTAS_INVENTARIO = ['' => 'Todos', 'tienda' => 'En la tienda', 'agotados' => 'Agotados', 'sincosto' => 'Sin costo'];

$categoria = (string) ($_GET['categoria'] ?? '');
$categoria = isset(CATEGORIAS[$categoria]) ? $categoria : '';
$vista = (string) ($_GET['vista'] ?? '');
$vista = isset(VISTAS_INVENTARIO[$vista]) ? $vista : '';
$q = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 60));

$where = ['1=1'];
$params = [];
if ($categoria !== '') {
    $where[] = 'categoria = :categoria';
    $params[':categoria'] = $categoria;
}
if ($q !== '') {
    $where[] = "(nombre LIKE :q1 ESCAPE '!' OR color LIKE :q2 ESCAPE '!' OR codigo LIKE :q3 ESCAPE '!')";
    $params[':q1'] = $params[':q2'] = $params[':q3'] = like($q);
}
$st = db()->prepare('SELECT * FROM productos WHERE ' . implode(' AND ', $where) . ' ORDER BY categoria, nombre, id');
$st->execute($params);
$todos = array_map('normaliza_producto', $st->fetchAll());

/** Cuentas de un producto. Lo que no se puede calcular (falta costo o precio) queda en null. */
function cuentas(array $p): array
{
    $tienda = piezas_en_tienda($p);
    $hayCosto = $p['costo'] !== null;
    $hayPrecio = $p['precio'] !== null;
    $margen = $hayCosto && $hayPrecio ? $p['precio'] - $p['costo'] : null;
    return [
        'tienda' => $tienda,
        'libres' => piezas_libres($p),
        'apartadas' => $p['estado'] === 'vendido' ? 0 : $p['apartadas'],
        'vendidas' => $p['vendidas'],
        'margen' => $margen,
        'porcentaje' => $margen !== null && $p['costo'] > 0 ? $margen / $p['costo'] * 100 : null,
        'invertido' => $hayCosto ? $p['costo'] * ($tienda + $p['vendidas']) : null,
        'ingresos' => $hayPrecio ? $p['precio'] * $p['vendidas'] : null,
        'ganancia' => $margen !== null ? $margen * $p['vendidas'] : null,
        'por_ganar' => $margen !== null ? $margen * $tienda : null,
        'valor_costo' => $hayCosto ? $p['costo'] * $tienda : null,
        'valor_precio' => $hayPrecio ? $p['precio'] * $tienda : null,
    ];
}

$filas = [];
foreach ($todos as $p) {
    $c = cuentas($p);
    $pasa = match ($vista) {
        'tienda' => $c['tienda'] > 0,
        'agotados' => $c['tienda'] === 0,
        'sincosto' => $p['costo'] === null,
        default => true,
    };
    if ($pasa) {
        $filas[] = [$p, $c];
    }
}

/* ---------- Totales de lo que se ve en la lista ---------- */
$t = ['tienda' => 0, 'apartadas' => 0, 'vendidas' => 0, 'invertido' => 0.0, 'ingresos' => 0.0, 'ganancia' => 0.0,
      'por_ganar' => 0.0, 'valor_costo' => 0.0, 'valor_precio' => 0.0, 'ingresos_con_costo' => 0.0, 'sin_costo' => 0];
foreach ($filas as [$p, $c]) {
    $t['tienda'] += $c['tienda'];
    $t['apartadas'] += $c['apartadas'];
    $t['vendidas'] += $c['vendidas'];
    $t['ingresos'] += $c['ingresos'] ?? 0;
    $t['valor_precio'] += $c['valor_precio'] ?? 0;
    if ($p['costo'] === null) {
        $t['sin_costo']++;
        continue;
    }
    $t['invertido'] += $c['invertido'];
    $t['valor_costo'] += $c['valor_costo'];
    $t['ingresos_con_costo'] += $c['ingresos'] ?? 0;
    $t['ganancia'] += $c['ganancia'] ?? 0;
    $t['por_ganar'] += $c['por_ganar'] ?? 0;
}
// Balance de hoy: lo que ya entró por ventas menos lo que costó todo lo que compraste (vendido y en la tienda).
$t['balance'] = $t['ingresos_con_costo'] - $t['invertido'];

/* ---------- Descargar para Excel ---------- */
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="inventario-punto-bonito-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // Para que Excel lea bien los acentos.
    $num = fn (?float $v) => $v === null ? '' : number_format($v, 2, '.', '');
    fputcsv($out, ['Código', 'Producto', 'Categoría', 'Color', 'Estado', 'Costo por pieza', 'Precio', 'Ganancia por pieza',
        'Libres', 'Apartadas', 'Vendidas', 'Invertido', 'Vendido ($)', 'Ganancia de lo vendido', 'Ganancia si vendes lo que queda']);
    foreach ($filas as [$p, $c]) {
        fputcsv($out, [$p['codigo'], $p['nombre'], CATEGORIAS[$p['categoria']]['nombre'], $p['color'], ESTADOS[$p['estado']],
            $num($p['costo']), $p['precio'] ?? '', $num($c['margen']), $c['libres'], $c['apartadas'], $c['vendidas'],
            $num($c['invertido']), $num($c['ingresos']), $num($c['ganancia']), $num($c['por_ganar'])]);
    }
    fclose($out);
    exit;
}

function enlace_inventario(array $cambios): string
{
    global $categoria, $vista, $q;
    $p = array_filter(array_merge(['categoria' => $categoria, 'vista' => $vista, 'q' => $q], $cambios), fn ($v) => $v !== '' && $v !== null);
    return '/admin/inventario.php' . ($p ? '?' . http_build_query($p) : '');
}
$aqui = $_SERVER['REQUEST_URI'] ?? '/admin/inventario.php';
$filtrado = $categoria !== '' || $vista !== '' || $q !== '';
$signo = fn (?float $v) => $v === null ? '' : ($v > 0.004 ? 'pos' : ($v < -0.004 ? 'neg' : ''));

$titulo = 'Inventario';
$volver = '/admin/';
require APP_DIR . '/vistas/admin-encabezado.php';
?>
<section class="inv-resumen" aria-label="Resumen del inventario">
  <div class="inv-tot">
    <span>Invertido</span><b><?= e(dinero($t['invertido'])) ?></b>
    <small>Lo que costó todo lo comprado (vendido y en la tienda)</small>
  </div>
  <div class="inv-tot">
    <span>Vendido</span><b><?= e(dinero($t['ingresos'])) ?></b>
    <small><?= $t['vendidas'] === 1 ? '1 pieza' : $t['vendidas'] . ' piezas' ?></small>
  </div>
  <div class="inv-tot <?= $signo($t['ganancia']) ?>">
    <span>Ganancia de lo vendido</span><b><?= e(dinero($t['ganancia'])) ?></b>
    <small>Precio menos costo de cada pieza vendida</small>
  </div>
  <div class="inv-tot dark <?= $signo($t['balance']) ?>">
    <span>Balance hoy</span><b><?= e(dinero($t['balance'])) ?></b>
    <small><?= $t['balance'] < 0 ? 'Te falta recuperar esto; lo que hay en la tienda todavía puede venderse' : 'Ya recuperaste lo invertido y esto es ganancia' ?></small>
  </div>
  <div class="inv-tot">
    <span>En la tienda</span><b><?= $t['tienda'] === 1 ? '1 pieza' : $t['tienda'] . ' piezas' ?></b>
    <small><?= $t['apartadas'] ? e(texto_apartadas($t['apartadas'])) . ' · ' : '' ?>Valen <?= e(dinero($t['valor_costo'])) ?> a costo y <?= e(dinero($t['valor_precio'])) ?> a precio de venta</small>
  </div>
  <div class="inv-tot <?= $signo($t['por_ganar']) ?>">
    <span>Si vendes lo que queda</span><b><?= e(dinero($t['por_ganar'])) ?></b>
    <small>Ganancia por venir</small>
  </div>
</section>
<?php if ($t['sin_costo']): ?>
  <p class="aviso-wa">✏️ <?= $t['sin_costo'] === 1 ? '1 producto no tiene' : $t['sin_costo'] . ' productos no tienen' ?> costo de compra y no entra<?= $t['sin_costo'] === 1 ? '' : 'n' ?> en las ganancias. <a href="<?= e(enlace_inventario(['vista' => 'sincosto'])) ?>">Ver cuáles</a></p>
<?php endif; ?>
<p class="hint inv-nota">Las cuentas usan el precio actual de cada producto<?= $filtrado ? ' y sólo lo que ves en la lista' : '' ?>. Lo vendido se cuenta desde que se usan los botones “Vendí 1”, “Pagó 1 apartada” o “Vendido”.</p>

<form class="filters" method="get" action="/admin/inventario.php">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar código, nombre o color" aria-label="Buscar">
  <select name="categoria" aria-label="Categoría" data-autosubmit>
    <option value="">Todas las categorías</option>
    <?php foreach (CATEGORIAS as $clave => $c): ?>
      <option value="<?= e($clave) ?>"<?= $categoria === $clave ? ' selected' : '' ?>><?= e($c['icono'] . ' ' . $c['nombre']) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if ($vista !== ''): ?><input type="hidden" name="vista" value="<?= e($vista) ?>"><?php endif; ?>
  <button class="btn" type="submit">Buscar</button>
</form>

<nav class="tabs" aria-label="Qué productos ver">
  <?php foreach (VISTAS_INVENTARIO as $clave => $nombre): ?>
    <a href="<?= e(enlace_inventario(['vista' => $clave])) ?>"<?= $vista === $clave ? ' aria-current="page"' : '' ?>><?= e($nombre) ?></a>
  <?php endforeach; ?>
</nav>

<p class="count"><?= count($filas) === 1 ? '1 producto' : count($filas) . ' productos' ?><?php if ($filtrado): ?> · <a href="/admin/inventario.php">Quitar filtros</a><?php endif; ?> · <a href="<?= e(enlace_inventario(['csv' => '1'])) ?>">⬇️ Descargar para Excel</a></p>

<?php if (!$filas): ?>
  <div class="empty"><strong>Sin productos</strong><p>Prueba con otro filtro.</p></div>
<?php endif; ?>

<ul class="items">
  <?php foreach ($filas as [$p, $c]): ?>
    <li class="item inv estado-<?= e($p['estado']) ?>">
      <a class="item-main" href="/admin/editar.php?id=<?= $p['id'] ?>&amp;volver=<?= e(rawurlencode($aqui)) ?>">
        <img src="<?= e(foto_url($p, true)) ?>" width="56" height="56" alt="" loading="lazy">
        <span class="item-text">
          <span class="item-code"><?= e($p['codigo']) ?> · <?= e(CATEGORIAS[$p['categoria']]['icono'] . ' ' . CATEGORIAS[$p['categoria']]['nombre']) ?></span>
          <strong><?= e($p['nombre']) ?></strong>
          <span class="item-meta">
            <?= $c['tienda'] === 0 ? 'Agotado' : e(texto_existencias($p)) . ($c['apartadas'] ? ' · ' . e(texto_apartadas($c['apartadas'])) : '') ?>
            · <?= $c['vendidas'] === 1 ? '1 vendida' : $c['vendidas'] . ' vendidas' ?>
          </span>
        </span>
      </a>
      <form class="inv-costo" method="post" action="/admin/accion.php">
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= $p['id'] ?>">
        <input type="hidden" name="volver" value="<?= e($aqui) ?>">
        <label>Costo por pieza
          <input name="costo" value="<?= $p['costo'] !== null ? e(rtrim(rtrim(number_format($p['costo'], 2, '.', ''), '0'), '.')) : '' ?>" inputmode="decimal" placeholder="Ej. 85" aria-label="Costo de compra de <?= e($p['codigo']) ?>">
        </label>
        <span class="inv-precio">Precio<b><?= $p['precio'] !== null ? e(precio($p['precio'])) : '—' ?></b></span>
        <button class="btn" name="accion" value="costo">Guardar</button>
      </form>
      <?php if ($c['margen'] !== null): ?>
        <dl class="inv-cifras">
          <div class="<?= $signo($c['margen']) ?>"><dt>Ganas por pieza</dt><dd><?= e(dinero($c['margen'])) ?><?= $c['porcentaje'] !== null ? ' <small>(' . round($c['porcentaje']) . '%)</small>' : '' ?></dd></div>
          <div class="<?= $signo($c['ganancia']) ?>"><dt>Ganancia de lo vendido</dt><dd><?= e(dinero($c['ganancia'])) ?></dd></div>
          <div><dt>Por ganar</dt><dd><?= e(dinero($c['por_ganar'])) ?></dd></div>
        </dl>
      <?php elseif ($p['costo'] === null): ?>
        <p class="inv-falta">Escribe el costo para ver la ganancia.</p>
      <?php else: ?>
        <p class="inv-falta">Este producto no tiene precio: ponle precio para ver la ganancia.</p>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
</ul>
<?php require APP_DIR . '/vistas/admin-pie.php';
