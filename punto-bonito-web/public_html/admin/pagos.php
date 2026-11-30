<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../../app/bootstrap.php') ? __DIR__ . '/../../app/bootstrap.php' : __DIR__ . '/../app/bootstrap.php';
requiere_login();

// "Revisar de nuevo": vuelve a preguntar a Mercado Pago por un pago (por si el aviso no llegó).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $accion = (string) ($_POST['accion'] ?? '');
    if ($accion === 'buscar') {
        $n = mp_buscar_pagos_recientes();
        aviso($n < 0 ? 'Mercado Pago no respondió. Intenta de nuevo en un rato.' : ($n === 0 ? 'No encontramos pagos nuevos de la tienda en los últimos 7 días.' : "Listo: se revisaron $n pagos de la tienda."), $n < 0 ? 'error' : 'ok');
        redirigir('/admin/pagos.php');
    }
    if ($accion === 'reenviar') {
        $st = db()->prepare('SELECT * FROM pagos WHERE pago_id = :id');
        $st->execute([':id' => preg_replace('/\D/', '', (string) ($_POST['pago_id'] ?? ''))]);
        $pg = $st->fetch();
        $ok = $pg && avisar_pago_por_correo($pg);
        aviso($ok ? 'Correo reenviado a ' . ajuste('correo_avisos') . '.' : 'No se pudo enviar el correo. Revisa tu correo en Ajustes.', $ok ? 'ok' : 'error');
        redirigir('/admin/pagos.php');
    }
    $id = preg_replace('/\D/', '', (string) ($_POST['pago_id'] ?? ''));
    aviso(mp_registrar_pago($id) ? 'Pago actualizado.' : 'No se encontró ese pago en Mercado Pago.', 'ok');
    redirigir('/admin/pagos.php');
}

// Al abrir esta página se revisan solos los pagos recientes en Mercado Pago (máximo cada 5 minutos),
// por si algún aviso automático no llegó.
if ((string) cfg('mp_access_token', '') !== '' && time() - (int) ajuste('mp_ultima_busqueda') > 300) {
    guardar_ajuste('mp_ultima_busqueda', (string) time());
    mp_buscar_pagos_recientes();
}
$pagos = db()->query('SELECT * FROM pagos ORDER BY id DESC LIMIT 200')->fetchAll();
// Personas que dejaron sus datos pero no terminaron de pagar (últimos 7 días), para darles seguimiento.
$sinPagar = db()->prepare('SELECT * FROM pedidos WHERE creado_en >= :d AND id NOT IN (SELECT pedido_id FROM pagos WHERE pedido_id IS NOT NULL) ORDER BY id DESC LIMIT 50');
$sinPagar->execute([':d' => date('Y-m-d H:i:s', time() - 7 * 86400)]);
$sinPagar = $sinPagar->fetchAll();
// Lista de productos de un pedido (carrito o un solo producto), uno por renglón.
$articulosHtml = function (?array $ped, string $codigo, int $piezas): string {
    $lista = $ped ? articulos_pedido($ped) : [[$codigo, $piezas]];
    $html = [];
    foreach ($lista as [$c, $n]) {
        if ($c === 'PRUEBA') {
            $html[] = 'Cobro de prueba de $10 (no aparta nada)';
            continue;
        }
        $pr = producto_por_codigo($c);
        $html[] = e($n . ' × ' . ($pr ? $pr['nombre'] : 'Producto') . ' (' . $c . ')');
    }
    return '<small>' . implode('<br>', $html) . '</small>';
};
$waCliente = fn (string $tel, string $msg) => 'https://wa.me/52' . $tel . '?text=' . rawurlencode($msg);
$titulo = 'Pagos en línea';
$volver = '/admin/';
require APP_DIR . '/vistas/admin-encabezado.php';
?>
<?php if (mp_modo_prueba()): ?>
  <p class="aviso-wa">🧪 Mercado Pago está en <b>modo prueba</b>: los pagos de aquí son de prueba (no es dinero real). Cambia a producción en <a href="/admin/ajustes.php">Ajustes</a>.</p>
<?php endif; ?>
<?php if (!mp_configurado()): ?>
  <p class="aviso-wa">Mercado Pago todavía no está conectado. Se conecta en <a href="/admin/ajustes.php">Ajustes de la tienda</a>.</p>
<?php endif; ?>
<section class="panel">
  <h2>¿Falta algún pago?</h2>
  <p class="hint">Si alguien te pagó y no aparece aquí, toca el botón: revisamos directo en Mercado Pago los pagos de los últimos 7 días.</p>
  <form method="post">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="buscar">
    <button class="btn primary block" type="submit">🔄 Buscar pagos en Mercado Pago</button>
  </form>
  <?php if ((string) ajuste('mp_ultimo_aviso') !== ''): ?><p class="hint">Último aviso automático de Mercado Pago: <?= e((string) ajuste('mp_ultimo_aviso')) ?></p><?php endif; ?>
  <?php if ((string) ajuste('mp_ultimo_error') !== ''): ?><p class="hint">Último error de Mercado Pago: <?= e((string) ajuste('mp_ultimo_error')) ?></p><?php endif; ?>
  <?php if ((string) ajuste('correo_ultimo') !== ''): ?><p class="hint">Último correo de venta: <?= e((string) ajuste('correo_ultimo')) ?></p><?php endif; ?>
</section>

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
              <?php $ped = pedido_por_id($pg['pedido_id'] !== null ? (int) $pg['pedido_id'] : null); ?>
              <?= $articulosHtml($ped, $pg['codigo'], (int) $pg['piezas']) ?><br>
              <?php if ($ped): ?>
                <span class="cliente-pago">👤 <b><?= e($ped['nombre']) ?></b> · 📱 <?= e(telefono_bonito($ped['telefono'])) ?><?= $ped['nota'] !== '' ? '<br>📝 ' . e($ped['nota']) : '' ?></span><br>
              <?php endif; ?>
              <small><?= e($pg['cliente'] !== '' ? 'Mercado Pago: ' . $pg['cliente'] : ($ped ? '' : 'Sin datos de la clienta')) ?> · <?= e(date('d/m/Y H:i', strtotime($pg['creado_en']))) ?> · Operación (Payment ID) <?= e($pg['pago_id']) ?><?= ($pg['orden_id'] ?? '') !== '' ? ' · Orden (Merchant order) ' . e($pg['orden_id']) : '' ?></small>
            </span>
          </div>
          <?php if ($ped): ?>
            <a class="btn block wa-cliente" href="<?= e($waCliente($ped['telefono'], '¡Hola, ' . $ped['nombre'] . '! 💖 Te escribimos de Punto Bonito por tu compra en línea' . ($prod ? ' de ' . $prod['nombre'] : '') . '. ')) ?>" target="_blank" rel="noopener">💬 Escribirle por WhatsApp</a>
          <?php endif; ?>
          <?php if ($pg['estado'] === 'approved' && (string) ajuste('correo_avisos') !== ''): ?>
            <form method="post" class="mini-form">
              <?= csrf_campo() ?>
              <input type="hidden" name="accion" value="reenviar">
              <input type="hidden" name="pago_id" value="<?= e($pg['pago_id']) ?>">
              <button class="btn block" type="submit">📧 Reenviarme el correo de esta venta</button>
            </form>
          <?php endif; ?>
          <?php if ($pg['estado'] !== 'approved' || ($pg['orden_id'] ?? '') === ''): ?>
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
<?php if ($sinPagar): ?>
<section class="panel">
  <h2>Empezaron a pagar y no terminaron</h2>
  <p class="hint">Dejaron sus datos en los últimos 7 días pero Mercado Pago no ha avisado de su pago. Puedes escribirles por si necesitan ayuda.</p>
  <ul class="users">
    <?php foreach ($sinPagar as $ped): $prod = producto_por_codigo($ped['codigo']); ?>
      <li>
        <div class="user-row"><span>
          👤 <b><?= e($ped['nombre']) ?></b> · 📱 <?= e(telefono_bonito($ped['telefono'])) ?><br>
          <?= $articulosHtml($ped, $ped['codigo'], (int) $ped['piezas']) ?><br>
          <small><?= e(date('d/m/Y H:i', strtotime($ped['creado_en']))) ?></small>
          <?= $ped['nota'] !== '' ? '<br><small>📝 ' . e($ped['nota']) . '</small>' : '' ?>
        </span></div>
        <a class="btn block wa-cliente" href="<?= e($waCliente($ped['telefono'], '¡Hola, ' . $ped['nombre'] . '! 👋 Te escribimos de Punto Bonito. Vimos que querías pagar en línea' . ($prod ? ' ' . $prod['nombre'] : ' tu pedido') . '. ¿Te podemos ayudar?')) ?>" target="_blank" rel="noopener">💬 Escribirle por WhatsApp</a>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
<?php require APP_DIR . '/vistas/admin-pie.php';
