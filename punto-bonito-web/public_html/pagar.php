<?php
declare(strict_types=1);
// Botón "Pagar en línea": crea la orden en Mercado Pago y manda a la clienta a pagar.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

$codigo = (string) ($_GET['c'] ?? '');
$piezas = max(1, min(10, (int) ($_GET['n'] ?? 1)));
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
} else {
    $piezas = min($piezas, piezas_libres($p));
    $liga = mp_crear_pago($p, $piezas);
    if ($liga) {
        header('Location: ' . $liga, true, 303);
        exit;
    }
    $problema = 'No pudimos abrir Mercado Pago en este momento.';
}

$titulo = 'Pagar en línea | Punto Bonito';
$descripcion = 'Pago en línea de Punto Bonito.';
$canonical = '/';
$noindex = true;
require APP_DIR . '/vistas/tienda-encabezado.php';
?>
<main class="wrap">
  <section class="lista">
    <div class="vacio">
      <strong><?= e($problema) ?></strong>
      <p>Escríbenos y te ayudamos a comprarlo por WhatsApp.</p>
      <a class="btn" href="<?= e(whatsapp_link($p ? mensaje_producto($p, 'comprar') : '¡Hola, Punto Bonito! 👋 Quiero comprar un producto.')) ?>" target="_blank" rel="noopener">Escribir por WhatsApp</a>
    </div>
  </section>
<?php require APP_DIR . '/vistas/tienda-pie.php';
