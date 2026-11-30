<?php
declare(strict_types=1);
// Botón "Pagar en línea": primero la clienta deja su nombre y WhatsApp (para saber quién compró
// y poder contactarla); luego se crea la orden en Mercado Pago y se le manda a pagar.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

$codigo = (string) ($_REQUEST['c'] ?? '');
$piezas = max(1, min(10, (int) ($_REQUEST['n'] ?? 1)));
$p = preg_match('/^[A-Za-z]{1,3}-\d{1,6}$/', $codigo) ? producto_por_codigo($codigo) : null;

$problema = null;
if (!mp_configurado()) {
    $problema = 'El pago en línea todavía no está activo.';
} elseif (!$p || !producto_visible($p)) {
    $problema = 'Este producto ya no está disponible.';
} elseif ($p['estado'] !== 'disponible' || piezas_libres($p) < 1) {
    $problema = 'Este producto ya está apartado o agotado.';
} elseif ($p['precio'] === null) {
    $problema = 'Este producto no tiene precio publicado.';
}

$errores = [];
$nombre = trim(mb_substr((string) ($_POST['nombre'] ?? ''), 0, 80));
$telefono = trim(mb_substr((string) ($_POST['telefono'] ?? ''), 0, 20));
$nota = trim(mb_substr((string) ($_POST['nota'] ?? ''), 0, 200));

if ($problema === null) {
    $piezas = min($piezas, piezas_libres($p));
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['sitio'] ?? '') === '') {   // "sitio" es una trampa para robots
        $pedido = crear_pedido($p, $piezas, $nombre, $telefono, $nota);
        if (isset($pedido['errores'])) {
            $errores = $pedido['errores'];
        } else {
            $liga = mp_crear_pago($p, $piezas, $pedido);
            if ($liga) {
                header('Location: ' . $liga, true, 303);
                exit;
            }
            $problema = 'No pudimos abrir Mercado Pago en este momento.';
        }
    }
}

$titulo = 'Pagar en línea | Punto Bonito';
$descripcion = 'Pago en línea de Punto Bonito.';
$canonical = '/';
$noindex = true;
require APP_DIR . '/vistas/tienda-encabezado.php';
?>
<main class="wrap">
  <section class="lista">
  <?php if ($problema !== null): ?>
    <div class="vacio">
      <strong><?= e($problema) ?></strong>
      <p>Escríbenos y te ayudamos a comprarlo por WhatsApp.</p>
      <a class="btn" href="<?= e(whatsapp_link($p ? mensaje_producto($p, 'comprar') : '¡Hola, Punto Bonito! 👋 Quiero comprar un producto.')) ?>" target="_blank" rel="noopener">Escribir por WhatsApp</a>
    </div>
  <?php else: ?>
    <p class="migas"><a href="/">Inicio</a> › <a href="<?= e(producto_url($p)) ?>"><?= e($p['nombre']) ?></a> › Pagar en línea</p>
    <div class="pagar">
      <div class="pagar-prod">
        <img src="<?= e(foto_url($p, true)) ?>" width="120" height="120" alt="<?= e(texto_alt($p)) ?>">
        <div>
          <b><?= e($p['nombre']) ?></b>
          <span class="cod"><?= e($p['codigo']) ?> · <?= $piezas === 1 ? '1 pieza' : $piezas . ' piezas' ?></span>
          <span class="precio">Total: <?= e(precio((int) round($p['precio'] * $piezas))) ?></span>
        </div>
      </div>
      <h1>¿A quién le entregamos?</h1>
      <p>Déjanos tu nombre y tu WhatsApp para avisarte cuando llegue tu pago y ponernos de acuerdo con la entrega.</p>
      <?php if ($errores): ?>
        <div class="errores" role="alert"><?php foreach ($errores as $er): ?><p><?= e($er) ?></p><?php endforeach; ?></div>
      <?php endif; ?>
      <form method="post" action="/pagar.php" class="form-pagar">
        <input type="hidden" name="c" value="<?= e($p['codigo']) ?>">
        <input type="hidden" name="n" value="<?= $piezas ?>">
        <label>Tu nombre <input name="nombre" required minlength="3" maxlength="80" autocomplete="name" value="<?= e($nombre) ?>"></label>
        <label>Tu WhatsApp (10 dígitos) <input name="telefono" type="tel" required inputmode="tel" pattern="[0-9 ()+\-]{10,20}" maxlength="20" autocomplete="tel-national" placeholder="981 123 4567" value="<?= e($telefono) ?>"></label>
        <label>Nota (opcional) <input name="nota" maxlength="200" placeholder="Ej. paso a recoger el sábado" value="<?= e($nota) ?>"></label>
        <label class="trampa" aria-hidden="true">No llenar <input name="sitio" tabindex="-1" autocomplete="off"></label>
        <button type="submit" class="btn-pagar">💳 Continuar a Mercado Pago</button>
      </form>
      <p class="nota-pago">Tus datos solo los usa Punto Bonito para contactarte por tu compra.</p>
    </div>
  <?php endif; ?>
  </section>
<?php require APP_DIR . '/vistas/tienda-pie.php';
