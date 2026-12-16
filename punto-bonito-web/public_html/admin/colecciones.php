<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../../app/bootstrap.php') ? __DIR__ . '/../../app/bootstrap.php' : __DIR__ . '/../app/bootstrap.php';
requiere_login();

/*
 * Colecciones (Para maestras, Para enfermeras…): crear, editar, eliminar y elegir sus productos.
 * Un producto puede estar en varias colecciones y sigue saliendo en su categoría (Tazas, Bolsos…).
 */
$pdo = db();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$c = null;
if ($id) {
    $st = $pdo->prepare('SELECT * FROM colecciones WHERE id = :id');
    $st->execute([':id' => $id]);
    $c = $st->fetch() ?: null;
    if (!$c) {
        aviso('No se encontró la colección.', 'error');
        redirigir('/admin/colecciones.php');
    }
}
$nueva = isset($_GET['nueva']);
$f = [
    'nombre' => $c['nombre'] ?? '',
    'icono' => $c['icono'] ?? '',
    'descripcion' => $c['descripcion'] ?? '',
    'orden' => (string) ($c['orden'] ?? '0'),
];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $accion = (string) ($_POST['accion'] ?? 'guardar');

    if ($accion === 'eliminar' && $c) {
        $pdo->prepare('DELETE FROM producto_coleccion WHERE coleccion_id = :id')->execute([':id' => $c['id']]);
        $pdo->prepare('DELETE FROM colecciones WHERE id = :id')->execute([':id' => $c['id']]);
        borrar_foto($c['foto']);
        aviso("Se eliminó la colección “{$c['nombre']}”. Sus productos siguen en la tienda, en su categoría.");
        redirigir('/admin/colecciones.php');
    }

    if ($accion === 'quitar' && $c) {
        $pid = (int) ($_POST['producto'] ?? 0);
        $pdo->prepare('DELETE FROM producto_coleccion WHERE coleccion_id = :c AND producto_id = :p')->execute([':c' => $c['id'], ':p' => $pid]);
        aviso('Se quitó de la colección (sigue en la tienda).');
        redirigir('/admin/colecciones.php?id=' . $c['id']);
    }

    if ($accion === 'agregar' && $c) {
        // Códigos separados por coma, espacio o renglón: "TAZ-0003, BOL-0012".
        $codigos = array_filter(preg_split('/[\s,;]+/', strtoupper((string) ($_POST['codigos'] ?? ''))));
        $agregados = [];
        $noExisten = [];
        $ins = $pdo->prepare('INSERT INTO producto_coleccion (producto_id, coleccion_id) VALUES (:p, :c)');
        $ya = $pdo->prepare('SELECT 1 FROM producto_coleccion WHERE producto_id = :p AND coleccion_id = :c');
        foreach (array_unique($codigos) as $cod) {
            $prod = codigo_valido($cod) ? producto_por_codigo($cod) : null;
            if (!$prod) {
                $noExisten[] = $cod;
                continue;
            }
            $ya->execute([':p' => $prod['id'], ':c' => $c['id']]);
            if (!$ya->fetchColumn()) {
                $ins->execute([':p' => $prod['id'], ':c' => $c['id']]);
            }
            $agregados[] = $prod['codigo'];
        }
        if ($agregados) {
            aviso('Listo: ' . implode(', ', $agregados) . ' ya está' . (count($agregados) > 1 ? 'n' : '') . ' en “' . $c['nombre'] . '”.'
                . ($noExisten ? ' No encontré: ' . implode(', ', $noExisten) . '.' : ''));
        } else {
            aviso($noExisten ? 'No encontré esos códigos: ' . implode(', ', $noExisten) . '.' : 'Escribe al menos un código, por ejemplo TAZ-0003.', 'error');
        }
        redirigir('/admin/colecciones.php?id=' . $c['id']);
    }

    // Guardar (nueva o editada).
    $f = [
        'nombre' => trim(preg_replace('/\s+/u', ' ', (string) ($_POST['nombre'] ?? ''))),
        'icono' => trim((string) ($_POST['icono'] ?? '')),
        'descripcion' => trim((string) ($_POST['descripcion'] ?? '')),
        'orden' => trim((string) ($_POST['orden'] ?? '0')),
    ];
    if ($f['nombre'] === '' || mb_strlen($f['nombre']) > 60) {
        $errores[] = 'Escribe el nombre de la colección (hasta 60 letras).';
    }
    if (mb_strlen($f['icono']) > 4) {
        $errores[] = 'En el ícono pon sólo un emoji, por ejemplo 🍎.';
    }
    if (mb_strlen($f['descripcion']) > 300) {
        $errores[] = 'La descripción puede tener hasta 300 letras.';
    }
    $slug = slug($f['nombre'], 60);
    if ($slug === '') {
        $errores[] = 'El nombre necesita al menos una letra o número.';
    } else {
        $st = $pdo->prepare('SELECT nombre FROM colecciones WHERE slug = :s AND id <> :id');
        $st->execute([':s' => $slug, ':id' => $c['id'] ?? 0]);
        if (($otra = $st->fetchColumn()) !== false) {
            $errores[] = "Ya tienes una colección que se llama “{$otra}”.";
        }
    }
    $archivo = $_FILES['foto'] ?? null;
    [$hayFoto, $erroresFoto] = validar_archivo_foto($archivo, false);
    $errores = array_merge($errores, $erroresFoto);

    if (!$errores) {
        try {
            $foto = $c['foto'] ?? '';
            if ($hayFoto) {
                $foto = guardar_foto($archivo['tmp_name'], 'col', $f['nombre']);
            } elseif (!empty($_POST['quitar_foto'])) {
                $foto = '';
            }
            $datos = [':s' => $slug, ':n' => $f['nombre'], ':d' => $f['descripcion'], ':i' => $f['icono'], ':f' => $foto, ':o' => (int) $f['orden']];
            if ($c) {
                $datos[':id'] = $c['id'];
                $pdo->prepare('UPDATE colecciones SET slug = :s, nombre = :n, descripcion = :d, icono = :i, foto = :f, orden = :o WHERE id = :id')->execute($datos);
                if ($foto !== $c['foto']) {
                    borrar_foto($c['foto']);
                }
                aviso("“{$f['nombre']}” guardada.");
                redirigir('/admin/colecciones.php?id=' . $c['id']);
            }
            $datos[':a'] = ahora();
            $pdo->prepare('INSERT INTO colecciones (slug, nombre, descripcion, icono, foto, orden, creado_en) VALUES (:s, :n, :d, :i, :f, :o, :a)')->execute($datos);
            $nuevoId = (int) $pdo->lastInsertId();
            aviso("¡Listo! Ya existe “{$f['nombre']}”. Ahora agrégale productos: aquí abajo con sus códigos, o desde Editar producto.");
            redirigir('/admin/colecciones.php?id=' . $nuevoId);
        } catch (RuntimeException $ex) {
            $errores[] = $ex->getMessage();
        } catch (PDOException $ex) {
            error_log('Punto Bonito: ' . $ex->getMessage());
            $errores[] = 'No se pudo guardar. Intenta de nuevo en un momento.';
        }
    }
    $nueva = !$c;
}

$titulo = $c ? $c['nombre'] : ($nueva ? 'Nueva colección' : 'Colecciones');
$volver = ($c || $nueva) ? '/admin/colecciones.php' : '/admin/';
require APP_DIR . '/vistas/admin-encabezado.php';

if (!$c && !$nueva):
    $lista = colecciones(true);
    $total = array_column($pdo->query('SELECT coleccion_id, COUNT(*) AS n FROM producto_coleccion GROUP BY coleccion_id')->fetchAll(), 'n', 'coleccion_id');
?>
<section class="panel">
  <h2>✨ Tus colecciones</h2>
  <p class="hint">Agrupa productos por tema: “Para maestras”, “Para enfermeras”, “Día de las madres”… Un producto puede estar en varias colecciones y <b>sigue saliendo en su categoría</b> (una taza sigue en Tazas). En la tienda salen como tarjetas en la portada, debajo de las secciones de Boni, cuando tienen al menos un producto a la vista.</p>
  <a class="btn primary block" href="/admin/colecciones.php?nueva=1">＋ Crear colección</a>
</section>
<?php if ($lista): ?>
<ul class="items">
  <?php foreach ($lista as $col): $foto = coleccion_foto($col); ?>
  <li class="item">
    <a class="item-main" href="/admin/colecciones.php?id=<?= (int) $col['id'] ?>">
      <?php if ($foto): ?><img src="<?= e($foto) ?>" alt=""><?php else: ?><span class="col-icono" aria-hidden="true"><?= e($col['icono'] !== '' ? $col['icono'] : '✨') ?></span><?php endif; ?>
      <span><b><?= e($col['nombre']) ?></b><br><small class="hint"><?= (int) ($total[$col['id']] ?? 0) === 1 ? '1 producto' : (int) ($total[$col['id']] ?? 0) . ' productos' ?><?= $col['n'] === 0 ? ' · no se ve en la tienda todavía' : ' · ' . $col['n'] . ' a la vista' ?></small></span>
    </a>
  </li>
  <?php endforeach; ?>
</ul>
<?php else: ?>
<p class="hint center">Todavía no tienes colecciones.</p>
<?php endif; ?>

<?php else: ?>
<form class="panel" method="post" enctype="multipart/form-data">
  <?= csrf_campo() ?>
  <?php if ($c): ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><?php endif; ?>
  <input type="hidden" name="accion" value="guardar">
  <?php if ($errores): ?>
    <div class="error"><?php foreach ($errores as $err): ?><p><?= e($err) ?></p><?php endforeach; ?></div>
  <?php endif; ?>
  <label>Nombre de la colección
    <input name="nombre" value="<?= e($f['nombre']) ?>" maxlength="60" required placeholder="Ej. Para maestras">
  </label>
  <div class="two">
    <label>Ícono <small>(un emoji, opcional)</small>
      <input name="icono" value="<?= e($f['icono']) ?>" maxlength="8" placeholder="🍎">
    </label>
    <label>Orden <small>(el número más chico sale primero)</small>
      <input name="orden" type="number" value="<?= e($f['orden']) ?>" min="0" max="999" inputmode="numeric">
    </label>
  </div>
  <label>Descripción <small>(opcional, sale arriba de la colección y en Google)</small>
    <textarea name="descripcion" rows="2" maxlength="300" placeholder="Ej. Regalos bonitos para agradecer a tu maestra: tazas, termos, bolsos y más."><?= e($f['descripcion']) ?></textarea>
  </label>
  <label class="photo-pick">
    <?php $foto = $c ? coleccion_foto($c, false) : null; ?>
    <img data-preview src="<?= e($foto ?? '') ?>" alt=""<?= $foto ? '' : ' hidden' ?>>
    <span class="photo-cta" data-photo-cta><?= $foto ? '📷 Cambiar imagen de la tarjeta' : '📷 Imagen de la tarjeta (opcional)' ?></span>
    <input type="file" name="foto" accept="image/*" data-foto>
  </label>
  <p class="hint">Puede ser un Boni o una foto de los productos. Si no pones imagen, la tarjeta sale con el ícono.</p>
  <?php if ($foto): ?><label class="check"><input type="checkbox" name="quitar_foto" value="1"> Quitar la imagen</label><?php endif; ?>
  <button class="btn primary block" type="submit"><?= $c ? 'Guardar cambios' : 'Crear colección' ?></button>
</form>

<?php if ($c):
    $st = $pdo->prepare('SELECT p.* FROM productos p JOIN producto_coleccion pc ON pc.producto_id = p.id WHERE pc.coleccion_id = :c ORDER BY p.categoria, p.nombre');
    $st->execute([':c' => $c['id']]);
    $prods = array_map('normaliza_producto', $st->fetchAll());
?>
<section class="panel">
  <h2>🛍️ Productos en esta colección (<?= count($prods) ?>)</h2>
  <form method="post" class="panel-sub">
    <?= csrf_campo() ?>
    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
    <input type="hidden" name="accion" value="agregar">
    <label>Agregar por código
      <input name="codigos" placeholder="TAZ-0003, BOL-0012, TER-0004" autocapitalize="characters" autocomplete="off" spellcheck="false">
    </label>
    <button class="btn block" type="submit">＋ Agregar</button>
  </form>
  <p class="hint">También puedes marcar la colección al editar cada producto. Los productos siguen en su categoría.</p>
  <?php if ($prods): ?>
  <ul class="items">
    <?php foreach ($prods as $p): ?>
    <li class="item estado-<?= e($p['estado']) ?>">
      <div class="item-main">
        <img src="<?= e(foto_url($p, true)) ?>" alt="" loading="lazy">
        <span><b><?= e($p['nombre']) ?></b><br><small class="hint"><?= e($p['codigo']) ?> · <?= e(CATEGORIAS[$p['categoria']]['nombre'] ?? $p['categoria']) ?> · <?= e(ESTADOS[$p['estado']]) ?></small></span>
      </div>
      <form method="post" class="col-quitar">
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <input type="hidden" name="producto" value="<?= (int) $p['id'] ?>">
        <button class="link" name="accion" value="quitar">Quitar de la colección</button>
      </form>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <a class="btn block" href="<?= e(coleccion_url($c)) ?>" target="_blank" rel="noopener">Ver en la tienda ↗</a>
</section>

<section class="panel danger-zone">
  <h2>Eliminar colección</h2>
  <p class="hint">Cuando ya no esté disponible. Sólo se borra la colección: sus productos siguen en la tienda, en su categoría.</p>
  <form method="post" data-confirm="¿Eliminar la colección “<?= e($c['nombre']) ?>”? Sus productos se quedan en la tienda.">
    <?= csrf_campo() ?>
    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
    <button class="btn danger block" name="accion" value="eliminar">🗑️ Eliminar colección</button>
  </form>
</section>
<?php endif; ?>
<?php endif; ?>
<?php require APP_DIR . '/vistas/admin-pie.php';
