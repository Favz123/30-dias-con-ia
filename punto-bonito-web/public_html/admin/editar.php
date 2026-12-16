<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../../app/bootstrap.php') ? __DIR__ . '/../../app/bootstrap.php' : __DIR__ . '/../app/bootstrap.php';
requiere_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$volver = (string) ($_GET['volver'] ?? $_POST['volver'] ?? '/admin/');
if (!preg_match('#^/admin/[^\s]*$#', $volver) || str_starts_with($volver, '//')) {
    $volver = '/admin/';
}

$p = null;
if ($id) {
    $st = db()->prepare('SELECT * FROM productos WHERE id = :id');
    $st->execute([':id' => $id]);
    $p = $st->fetch() ?: null;
    if (!$p) {
        aviso('No se encontró el producto.', 'error');
        redirigir('/admin/');
    }
    $p = normaliza_producto($p);
}

// Valores del formulario: los del producto, o los recordados del último que se subió.
$f = [
    'nombre' => $p['nombre'] ?? '',
    'color' => $p['color'] ?? ($_SESSION['ultima_color'] ?? ''),
    'categoria' => $p['categoria'] ?? ($_SESSION['ultima_categoria'] ?? ''),
    'precio' => isset($p['precio']) ? (string) $p['precio'] : '',
    'detalle' => $p['detalle'] ?? '',
    'descripcion' => $p['descripcion'] ?? '',
    'whatsapp_catalogo' => $p['whatsapp_catalogo'] ?? '',
    'cantidad' => isset($p['cantidad']) ? (string) max(1, $p['cantidad']) : '1',
    'vendidas' => isset($p['vendidas']) ? (string) $p['vendidas'] : '0',
    'costo' => isset($p['costo']) ? rtrim(rtrim(number_format($p['costo'], 2, '.', ''), '0'), '.') : '',
    'codigo' => $p['codigo'] ?? '',
];
$errores = [];
$todasColecciones = colecciones();
$enColecciones = $p ? colecciones_de_producto((int) $p['id']) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enColecciones = array_map('intval', (array) ($_POST['colecciones'] ?? []));
    verificar_csrf();
    $f = leer_campos_producto($_POST);
    $errores = validar_producto($f);
    // Código (SKU): sólo al editar. Si cambia, se revisa que tenga el formato y que nadie más lo use.
    $f['codigo'] = $p ? strtoupper(trim((string) ($_POST['codigo'] ?? $p['codigo']))) : '';
    $cambiaCodigo = $p && $f['codigo'] !== '' && $f['codigo'] !== $p['codigo'];
    if ($cambiaCodigo) {
        if (!codigo_valido($f['codigo'])) {
            $errores[] = 'El código debe tener letras, un guion y número, por ejemplo BOL-0012.';
        } else {
            $st = db()->prepare('SELECT nombre FROM productos WHERE codigo = :c AND id <> :id');
            $st->execute([':c' => $f['codigo'], ':id' => $p['id']]);
            if (($otro = $st->fetchColumn()) !== false) {
                $errores[] = "El código {$f['codigo']} ya lo tiene otro producto ({$otro}). Elige otro.";
            }
        }
    }
    $archivo = $_FILES['foto'] ?? null;
    [$hayFoto, $erroresFoto] = validar_archivo_foto($archivo, !$p);
    $errores = array_merge($errores, $erroresFoto);

    if (!$errores) {
        $ahora = ahora();
        $datos = [
            ':nombre' => $f['nombre'],
            ':color' => $f['color'],
            ':categoria' => $f['categoria'],
            ':precio' => $f['precio'] === '' ? null : (int) $f['precio'],
            ':detalle' => $f['detalle'],
            ':descripcion' => $f['descripcion'],
            ':wacat' => $f['whatsapp_catalogo'],
            ':cantidad' => (int) $f['cantidad'],
            ':act' => $ahora,
        ];
        $pdo = db();
        try {
            if ($p) {
                // Si bajó la cantidad, las apartadas no pueden ser más que las piezas.
                if ($p['estado'] !== 'vendido') {
                    $datos[':apartadas'] = min($p['apartadas'], (int) $f['cantidad']);
                    $datos[':estado'] = $datos[':apartadas'] >= (int) $f['cantidad'] ? 'apartado' : 'disponible';
                }
                $datos[':costo'] = leer_costo($f['costo']);
                $datos[':vendidas'] = (int) $f['vendidas'];
                $nuevaFoto = $hayFoto ? guardar_foto($archivo['tmp_name'], $p['codigo'], $f['nombre']) : null;
                $sql = 'UPDATE productos SET nombre = :nombre, color = :color, categoria = :categoria, precio = :precio,
                        detalle = :detalle, descripcion = :descripcion, whatsapp_catalogo = :wacat, cantidad = :cantidad, costo = :costo, vendidas = :vendidas, actualizado_en = :act'
                    . (isset($datos[':apartadas']) ? ', apartadas = :apartadas, estado = :estado' : '')
                    . ($nuevaFoto ? ', foto = :foto' : '') . ' WHERE id = :id';
                $datos[':id'] = $p['id'];
                if ($nuevaFoto) {
                    $datos[':foto'] = $nuevaFoto;
                }
                $pdo->prepare($sql)->execute($datos);
                guardar_colecciones_producto((int) $p['id'], $enColecciones);
                if ($nuevaFoto) {
                    borrar_foto($p['foto']);
                }
                if ($cambiaCodigo) {
                    cambiar_codigo((int) $p['id'], $f['codigo']);
                    aviso("Listo: {$p['codigo']} ahora es {$f['codigo']}. Sus ventas y pagos registrados pasaron al código nuevo.");
                    redirigir($volver);
                }
                aviso("{$p['codigo']} actualizada.");
                redirigir($volver);
            }

            // Producto nuevo: código automático (BOL-0001) y foto procesada.
            $codigo = crear_producto($f, $archivo['tmp_name']);
            if ($enColecciones && ($nuevo = producto_por_codigo($codigo))) {
                guardar_colecciones_producto((int) $nuevo['id'], $enColecciones);
            }

            $_SESSION['ultima_categoria'] = $f['categoria'];
            $_SESSION['ultima_color'] = $f['color'];
            aviso("¡Listo! $codigo ya está en el catálogo.");
            redirigir(isset($_POST['otra']) ? '/admin/editar.php' : '/admin/');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Punto Bonito: ' . $ex->getMessage());
            $errores[] = 'No se pudo guardar. Intenta de nuevo en un momento.';
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = $ex->getMessage();
        }
    }
}

$coloresSugeridas = colores_sugeridos();

$titulo = $p ? 'Editar ' . $p['codigo'] : 'Nuevo producto';
require APP_DIR . '/vistas/admin-encabezado.php';
?>
<form class="panel" method="post" enctype="multipart/form-data" data-foto-form>
  <?= csrf_campo() ?>
  <input type="hidden" name="volver" value="<?= e($volver) ?>">
  <?php if ($p): ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><?php endif; ?>

  <?php if ($errores): ?>
    <div class="error"><?php foreach ($errores as $err): ?><p><?= e($err) ?></p><?php endforeach; ?></div>
  <?php endif; ?>

  <label class="photo-pick">
    <img data-preview src="<?= $p ? e(foto_url($p)) : '' ?>" alt=""<?= $p ? '' : ' hidden' ?>>
    <span class="photo-cta" data-photo-cta><?= $p ? '📷 Cambiar foto' : '📷 Tomar o elegir foto' ?></span>
    <input type="file" name="foto" accept="image/*" data-foto<?= $p ? '' : ' required' ?>>
  </label>
  <p class="hint" data-foto-estado></p>

  <fieldset class="sizes">
    <legend>Categoría</legend>
    <?php foreach (categorias_activas($f['categoria']) as $clave => $t): ?>
      <label><input type="radio" name="categoria" value="<?= e($clave) ?>" required<?= $f['categoria'] === $clave ? ' checked' : '' ?>><span><b><?= e($t['icono']) ?></b><?= e($t['nombre']) ?></span></label>
    <?php endforeach; ?>
  </fieldset>

  <?php if ($todasColecciones): ?>
  <fieldset class="sizes colecciones-pick">
    <legend>Colecciones <small>(opcional, puedes marcar varias)</small></legend>
    <?php foreach ($todasColecciones as $col): ?>
      <label><input type="checkbox" name="colecciones[]" value="<?= (int) $col['id'] ?>"<?= in_array((int) $col['id'], $enColecciones, true) ? ' checked' : '' ?>><span><b><?= e($col['icono'] !== '' ? $col['icono'] : '✨') ?></b><?= e($col['nombre']) ?></span></label>
    <?php endforeach; ?>
  </fieldset>
  <p class="hint">Sigue saliendo en su categoría; además aparece en las colecciones que marques. <a href="/admin/colecciones.php">Crear o editar colecciones</a></p>
  <?php else: ?>
  <p class="hint">¿Quieres agruparlo por tema (Para maestras, Para enfermeras…)? <a href="/admin/colecciones.php">Crea una colección</a>.</p>
  <?php endif; ?>

  <?php if ($p): ?>
    <label>Código (SKU)
      <input name="codigo" value="<?= e($f['codigo']) ?>" maxlength="10" pattern="[A-Za-z]{1,3}-[0-9]{1,6}" autocapitalize="characters" autocomplete="off" spellcheck="false" required>
      <small class="hint">Cámbialo sólo si quedó mal. Las ventas, pagos e inventario de este producto pasan al código nuevo, y los enlaces con el código viejo siguen llevando aquí. En el catálogo de Facebook aparecerá como producto nuevo y Meta lo vuelve a revisar.</small>
    </label>
  <?php endif; ?>

  <label>Nombre del producto
    <input name="nombre" value="<?= e($f['nombre']) ?>" maxlength="120" required placeholder="Ej. Bolso tejido con flores">
  </label>

  <div class="two">
    <label>Color
      <input name="color" value="<?= e($f['color']) ?>" maxlength="60" list="colores" placeholder="Rosa">
      <datalist id="colores"><?php foreach ($coloresSugeridas as $m): ?><option value="<?= e($m) ?>"><?php endforeach; ?></datalist>
    </label>
    <label>Precio ($)
      <input name="precio" value="<?= e($f['precio']) ?>" inputmode="numeric" pattern="[0-9,.$ ]*" placeholder="350">
    </label>
  </div>

  <label>Cantidad (piezas iguales)
    <input class="qty" name="cantidad" type="number" min="1" max="<?= CANTIDAD_MAXIMA ?>" step="1" value="<?= e($f['cantidad']) ?>" inputmode="numeric" required>
    <small class="hint">Si te llegaron varias iguales, sube una sola foto y pon aquí cuántas son.</small>
  </label>

  <label>Costo de compra por pieza ($) <small>(opcional, sólo lo ves tú)</small>
    <input name="costo" value="<?= e($f['costo']) ?>" inputmode="decimal" pattern="[0-9,.$ ]*" placeholder="Ej. 85 o 18.50">
    <small class="hint">Lo que te costó cada pieza. Sirve para ver tus ganancias en el <a href="/admin/inventario.php">inventario</a>.</small>
  </label>

  <?php if ($p): ?>
    <label>Piezas vendidas en total
      <input class="qty" name="vendidas" type="number" min="0" max="99999" step="1" value="<?= e($f['vendidas']) ?>" inputmode="numeric">
      <small class="hint">Se suma sola con “Vendí”. Si vendiste piezas antes de que existiera el inventario, súmalas aquí a mano.</small>
    </label>
  <?php endif; ?>

  <label>Detalle destacado <small>(opcional)</small>
    <input name="detalle" value="<?= e($f['detalle']) ?>" maxlength="60" list="detalles" placeholder="Ej. Hecho a mano">
    <datalist id="detalles"><option value="Hecho a mano"><option value="Pieza única"><option value="Personalizable"><option value="Con cierre"><option value="Térmico"><option value="Incluye caja de regalo"><option value="Edición limitada"></datalist>
  </label>

  <label>Descripción <small>(opcional)</small>
    <textarea name="descripcion" rows="3" maxlength="1000" placeholder="Material, medidas, capacidad, detalles…"><?= e($f['descripcion']) ?></textarea>
  </label>

  <label>Enlace en el catálogo de WhatsApp <small>(opcional)</small>
    <input name="whatsapp_catalogo" type="url" inputmode="url" value="<?= e($f['whatsapp_catalogo']) ?>" maxlength="255" placeholder="https://wa.me/p/…">
    <small class="hint">En WhatsApp Business abre el artículo en tu catálogo, toca <b>Compartir → Copiar enlace</b> y pégalo aquí. Con él, “Comprar” y “Más info” abren ese artículo; “Apartar” sigue mandando el mensaje con el código.</small>
  </label>

  <div class="actions">
    <button class="btn primary block" type="submit" data-enviar>Guardar</button>
    <?php if (!$p): ?>
      <button class="btn block" type="submit" name="otra" value="1" data-enviar>Guardar y subir otra</button>
    <?php endif; ?>
  </div>
</form>

<?php if ($p): ?>
  <section class="panel danger-zone">
    <h2>Estado actual: <?= e(ESTADOS[$p['estado']]) ?><?= $p['estado'] !== 'vendido' ? ' · ' . e(texto_existencias($p)) . ($p['apartadas'] ? ' · ' . e(texto_apartadas($p['apartadas'])) : '') : '' ?></h2>
    <?php if ($p['estado'] !== 'vendido' && $p['cantidad'] > 1): ?>
      <p class="hint">Los botones de abajo cambian <b>todas</b> las piezas. Para una sola, usa “Apartar 1”, “Vendí” o “Pagó 1 apartada”.</p>
    <?php endif; ?>
    <form method="post" action="/admin/accion.php" class="qty-row">
      <?= csrf_campo() ?>
      <input type="hidden" name="id" value="<?= $p['id'] ?>">
      <input type="hidden" name="volver" value="<?= e('/admin/editar.php?id=' . $p['id']) ?>">
      <button class="btn" name="accion" value="vender_uno"<?= piezas_libres($p) < 1 ? ' disabled' : '' ?>>− Vendí</button>
      <label class="qty-n">Piezas <input type="number" name="piezas" value="1" min="1" max="<?= CANTIDAD_MAXIMA ?>" inputmode="numeric" aria-label="¿Cuántas piezas vendiste o llegaron?"></label>
      <button class="btn" name="accion" value="sumar_uno">+ Llegó</button>
    </form>
    <?php if ($p['estado'] !== 'vendido' && $p['cantidad'] > 1): ?>
      <?php $volverAqui = '/admin/editar.php?id=' . $p['id']; require APP_DIR . '/vistas/admin-apartar.php'; ?>
    <?php endif; ?>
    <form method="post" action="/admin/accion.php" class="states wide">
      <?= csrf_campo() ?>
      <input type="hidden" name="id" value="<?= $p['id'] ?>">
      <input type="hidden" name="volver" value="<?= e($volver) ?>">
      <button name="accion" value="disponible" class="st st-disp"<?= $p['estado'] === 'disponible' ? ' aria-pressed="true"' : '' ?>>Disponible</button>
      <button name="accion" value="apartado" class="st st-apar"<?= $p['estado'] === 'apartado' ? ' aria-pressed="true"' : '' ?>>Apartado</button>
      <button name="accion" value="vendido" class="st st-vend"<?= $p['estado'] === 'vendido' ? ' aria-pressed="true"' : '' ?>>Vendido</button>
    </form>
    <?php if ($p['estado'] === 'vendido' && producto_visible($p)): ?>
      <form method="post" action="/admin/accion.php">
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= $p['id'] ?>">
        <input type="hidden" name="volver" value="<?= e($volver) ?>">
        <button class="btn block" name="accion" value="ocultar">Quitar del catálogo ya (sin esperar <?= (int) cfg('dias_vendido', 3) ?> días)</button>
      </form>
    <?php endif; ?>
    <p class="hint"><a href="<?= e(producto_url($p)) ?>" target="_blank" rel="noopener">Ver cómo se ve en la tienda ↗</a></p>
    <form method="post" action="/admin/accion.php" data-confirm="¿Borrar <?= e($p['codigo']) ?> para siempre? Esto no se puede deshacer.">
      <?= csrf_campo() ?>
      <input type="hidden" name="id" value="<?= $p['id'] ?>">
      <input type="hidden" name="volver" value="/admin/">
      <button class="btn danger block" name="accion" value="borrar">Borrar producto</button>
    </form>
  </section>
<?php endif; ?>
<?php require APP_DIR . '/vistas/admin-pie.php';
