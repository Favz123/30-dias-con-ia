<?php
declare(strict_types=1);
// A esta página regresa la clienta después de pagar en Mercado Pago.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

$pagoId = preg_replace('/\D/', '', (string) ($_GET['payment_id'] ?? $_GET['collection_id'] ?? ''));
$pago = $pagoId !== '' ? mp_registrar_pago($pagoId) : null;   // por si el aviso automático tarda
$estado = $pago['estado'] ?? match ((string) ($_GET['r'] ?? '')) {
    'aprobado' => 'approved', 'pendiente' => 'pending', default => 'rejected',
};
$p = $pago ? producto_por_codigo($pago['codigo']) : null;
$nombre = $p ? $p['nombre'] . ' (' . $p['codigo'] . ')' : (($pago['codigo'] ?? '') === 'VARIOS' ? 'mi pedido del carrito' : 'mi compra');

$textos = [
    'approved' => ['¡Gracias! Tu pago quedó aprobado 💖', 'Ya te apartamos tu ' . ($p ? mb_strtolower(CATEGORIAS[$p['categoria']]['singular']) : 'producto') . '. Te escribiremos al WhatsApp que nos dejaste para coordinar la entrega (o escríbenos tú).',
        "¡Hola, Punto Bonito! 💖 Ya pagué en línea $nombre. Número de operación: $pagoId. ¿Cómo coordinamos la entrega?"],
    'pending' => ['Tu pago está en proceso ⏳', 'Si pagaste en OXXO o por transferencia, puede tardar un poco en confirmarse. En cuanto se apruebe, te apartamos tu producto.',
        "¡Hola, Punto Bonito! 👋 Hice un pago en línea de $nombre que está pendiente. Número de operación: $pagoId."],
    'rejected' => ['El pago no se completó', 'No se hizo ningún cargo. Puedes intentarlo de nuevo o escribirnos para pagar de otra forma.',
        "¡Hola, Punto Bonito! 👋 Intenté pagar en línea $nombre y no se pudo. ¿Me ayudan?"],
];
[$h1, $texto, $mensaje] = $textos[$estado === 'approved' ? 'approved' : (in_array($estado, ['pending', 'in_process', 'authorized'], true) ? 'pending' : 'rejected')];

$titulo = 'Pago en línea | Punto Bonito';
$descripcion = 'Resultado del pago en línea.';
$canonical = '/';
$noindex = true;
require APP_DIR . '/vistas/tienda-encabezado.php';
?>
<main class="wrap"<?php if ($pago && $estado === 'approved'): ?> data-ga-compra="<?= e($pagoId) ?>" data-ga-monto="<?= e((string) (float) $pago['monto']) ?>" data-ga-producto="<?= e((string) $pago['codigo']) ?>" data-ga-nombre="<?= e($p ? $p['nombre'] : 'Pedido del carrito') ?>"<?php endif; ?>>
  <section class="lista">
    <div class="vacio"<?= $estado === 'approved' && ($pago['codigo'] ?? '') === 'VARIOS' ? ' data-vaciar-carrito' : '' ?>>
      <strong style="font-size:22px"><?= e($h1) ?></strong>
      <p><?= e($texto) ?></p>
      <?php if ($pagoId !== ''): ?><p class="cod">Número de operación: <?= e($pagoId) ?></p><?php endif; ?>
      <a class="btn" href="<?= e(whatsapp_link($mensaje)) ?>" target="_blank" rel="noopener">Escribir por WhatsApp</a>
      <p><a href="/">Seguir viendo productos</a></p>
    </div>
  </section>
<?php require APP_DIR . '/vistas/tienda-pie.php';
