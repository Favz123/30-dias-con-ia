<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../../app/bootstrap.php') ? __DIR__ . '/../../app/bootstrap.php' : __DIR__ . '/../app/bootstrap.php';
requiere_login();

// "Revisar de nuevo": vuelve a preguntar a Mercado Pago por un pago (por si el aviso no llegó).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $id = preg_replace('/\D/', '', (string) ($_POST['pago_id'] ?? ''));
    aviso(mp_registrar_pago($id) ? 'Pago actualizado.' : 'No se encontró ese pago en Mercado Pago.', 'ok');
    redirigir('/admin/pagos.php');
}

$pagos = db()->query('SELECT * FROM pagos ORDER BY id DESC LIMIT 200')->fetchAll();
$titulo = 'Pagos en línea';
$volver = '/admin/';
require APP_DIR . '/vistas/admin-encabezado.php';
?>
<?php if (!mp_configurado()): ?>
  <p class="aviso-wa">Mercado Pago todavía no está conectado. Se conecta en <a href="/admin/ajustes.php">Ajustes de la tienda</a>.</p>
<?php endif; ?>
<section class="panel">
  <h2>Pagos recibidos</h2>
  <p class="hint">Cuando un pago queda <b>Pagado</b>, la pieza se aparta sola. Al entregarla, usa <b>🎉 Pagó 1 apartada</b> en el producto para contarla como vendida.</p>
  <?php if (!$pagos): ?>
    <p class="hint">Aún no hay pagos en línea.</p>
  <?php else: ?>
    <ul class="users">
      <?php foreach ($pagos as $pg): $prod = producto_por_codigo($pg['codigo']); ?>
        <li>
          <div class="user-row">
            <span>
              <b><?= e(ESTADOS_PAGO[$pg['estado']] ?? $pg['estado']) ?></b> · <?= e(precio((int) round((float) $pg['monto']))) ?>
              · <?= (int) $pg['piezas'] === 1 ? '1 pieza' : (int) $pg['piezas'] . ' piezas' ?><br>
              <small><?= e($pg['codigo']) ?><?= $prod ? ' · ' . e($prod['nombre']) : '' ?></small><br>
              <small><?= e($pg['cliente'] !== '' ? $pg['cliente'] : 'Sin datos de la clienta') ?> · <?= e(date('d/m/Y H:i', strtotime($pg['creado_en']))) ?> · Operación <?= e($pg['pago_id']) ?></small>
            </span>
          </div>
          <?php if ($pg['estado'] !== 'approved'): ?>
            <form method="post" class="mini-form">
              <?= csrf_campo() ?>
              <input type="hidden" name="pago_id" value="<?= e($pg['pago_id']) ?>">
              <button class="btn block" type="submit">Revisar de nuevo con Mercado Pago</button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php require APP_DIR . '/vistas/admin-pie.php';
