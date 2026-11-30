<?php
declare(strict_types=1);
// Carrito de compras: la lista vive en el navegador (localStorage) y llega aquí como ?c=BOL-0001*2,TAZ-0003*1.
// Desde aquí se paga todo junto con Mercado Pago o se manda el pedido por WhatsApp.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

if (!carrito_visible()) {
    header('Location: /', true, 302);
    exit;
}

$texto = mb_substr((string) ($_REQUEST['c'] ?? ''), 0, 600);
$lineas = leer_carrito($texto);
$validas = array_values(array_filter($lineas, fn ($l) => $l['ok']));
$total = 0;
$sinPrecio = false;
foreach ($validas as $l) {
    if ($l['p']['precio'] === null) {
        $sinPrecio = true;
    } else {
        $total += $l['p']['precio'] * $l['n'];
    }
}
$puedePagar = mp_configurado() && $validas && !$sinPrecio;

$errores = [];
$problema = null;
$nombre = trim(mb_substr((string) ($_POST['nombre'] ?? ''), 0, 80));
$telefono = trim(mb_substr((string) ($_POST['telefono'] ?? ''), 0, 20));
$nota = trim(mb_substr((string) ($_POST['nota'] ?? ''), 0, 200));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['sitio'] ?? '') === '' && $validas) {
    $accion = (string) ($_POST['accion'] ?? '');
    if ($accion === 'whatsapp') {
        [$nombreOk] = validar_contacto($nombre, '0000000000');
        header('Location: ' . whatsapp_link(mensaje_carrito($validas, mb_strlen($nombreOk) >= 3 ? $nombreOk : '')), true, 303);
        exit;
    }
    if ($accion === 'pagar' && $puedePagar) {
        $pedido = crear_pedido_carrito($validas, $nombre, $telefono, $nota);
        if (isset($pedido['errores'])) {
            $errores = $pedido['errores'];
        } else {
            $liga = mp_crear_pago_carrito($validas, $pedido);
            if ($liga) {
                header('Location: ' . $liga, true, 303);
                exit;
            }
            $problema = 'No pudimos abrir Mercado Pago en este momento. Puedes mandar tu pedido por WhatsApp.';
        }
    }
}

$titulo = 'Mi carrito | Punto Bonito';
$descripcion = 'Carrito de compras de Punto Bonito.';
$canonical = '/carrito.php';
$noindex = true;
require APP_DIR . '/vistas/tienda-encabezado.php';
?>
<main class="wrap">
  <section class="lista carrito" data-pagina-carrito data-texto="<?= e(carrito_texto($lineas)) ?>">
    <p class="migas"><a href="/">Inicio</a> › Mi carrito</p>
    <h1>🛍️ Mi carrito</h1>
    <?php if (!$lineas): ?>
      <div class="vacio" data-carrito-vacio>
        <strong>Tu carrito está vacío</strong>
        <p>Toca <b>🛒 Agregar al carrito</b> en los productos que te gusten.</p>
        <a class="btn" href="/">Ver productos</a>
      </div>
    <?php else: ?>
      <?php if ($problema): ?><div class="errores" role="alert"><p><?= e($problema) ?></p></div><?php endif; ?>
      <ul class="lineas">
        <?php foreach ($lineas as $l): $p = $l['p']; ?>
        <li class="linea<?= $l['ok'] ? '' : ' agotada' ?>">
          <a href="<?= e(producto_url($p)) ?>"><img src="<?= e(foto_url($p, true)) ?>" width="80" height="80" alt="<?= e(texto_alt($p)) ?>" loading="lazy"></a>
          <div class="l-info">
            <a class="l-nom" href="<?= e(producto_url($p)) ?>"><?= e($p['nombre']) ?></a>
            <span class="cod"><?= e($p['codigo']) ?> · <?= $p['precio'] !== null ? e(precio((int) $p['precio'])) . ' c/u' : 'Precio por WhatsApp' ?></span>
            <?php if ($l['motivo'] !== ''): ?><span class="l-aviso"><?= e($l['motivo']) ?></span><?php endif; ?>
          </div>
          <div class="l-cant">
            <?php if ($l['ok']): ?>
              <label class="sr-only" for="n-<?= e($p['codigo']) ?>">Piezas de <?= e($p['nombre']) ?></label>
              <select id="n-<?= e($p['codigo']) ?>" data-cant="<?= e($p['codigo']) ?>">
                <?php for ($i = 1; $i <= min(10, piezas_libres($p)); $i++): ?><option<?= $i === $l['n'] ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?>
              </select>
              <b><?= $p['precio'] !== null ? e(precio((int) round($p['precio'] * $l['n']))) : '—' ?></b>
            <?php endif; ?>
            <button type="button" class="quitar" data-quitar="<?= e($p['codigo']) ?>" aria-label="Quitar <?= e($p['nombre']) ?>">Quitar</button>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
      <p class="total">Total: <b><?= e(precio((int) round($total))) ?></b><?= $sinPrecio ? ' <small>+ productos con precio por confirmar</small>' : '' ?></p>

      <?php if ($validas): ?>
      <div class="pagar">
        <h2>¿A quién le entregamos?</h2>
        <p>Déjanos tu nombre y tu WhatsApp para avisarte cuando llegue tu pago y ponernos de acuerdo con la entrega.</p>
        <?php if ($errores): ?>
          <div class="errores" role="alert"><?php foreach ($errores as $er): ?><p><?= e($er) ?></p><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="post" action="/carrito.php" class="form-pagar">
          <input type="hidden" name="c" value="<?= e(carrito_texto($lineas)) ?>">
          <label>Tu nombre <input name="nombre" required minlength="3" maxlength="80" autocomplete="name" value="<?= e($nombre) ?>"></label>
          <label>Tu WhatsApp (10 dígitos) <input name="telefono" type="tel" required inputmode="tel" pattern="[0-9 ()+\-]{10,20}" maxlength="20" autocomplete="tel-national" placeholder="981 123 4567" value="<?= e($telefono) ?>"></label>
          <label>Nota (opcional) <input name="nota" maxlength="200" placeholder="Ej. paso a recoger el sábado" value="<?= e($nota) ?>"></label>
          <label class="trampa" aria-hidden="true">No llenar <input name="sitio" tabindex="-1" autocomplete="off"></label>
          <?php if ($puedePagar): ?>
            <button type="submit" name="accion" value="pagar" class="btn-pagar">💳 Pagar todo con Mercado Pago · <?= e(precio((int) round($total))) ?></button>
          <?php elseif (mp_configurado() && $sinPrecio): ?>
            <p class="nota-pago">Hay productos con precio por confirmar: mándanos tu pedido por WhatsApp y te decimos el total.</p>
          <?php endif; ?>
          <button type="submit" name="accion" value="whatsapp" formnovalidate class="btn-wa-pedido">Enviar mi pedido por WhatsApp</button>
        </form>
        <p class="nota-pago">Por WhatsApp también puedes <b>apartar</b>: te decimos el anticipo y el plazo.</p>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </section>
<?php require APP_DIR . '/vistas/tienda-pie.php';
