<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../../app/bootstrap.php') ? __DIR__ . '/../../app/bootstrap.php' : __DIR__ . '/../app/bootstrap.php';
requiere_login();

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $accion = (string) ($_POST['accion'] ?? '');

    if ($accion === 'whatsapp') {
        $tel = preg_replace('/\D/', '', (string) ($_POST['whatsapp'] ?? ''));
        if (strlen($tel) === 10) {
            $tel = '52' . $tel;
        }
        if (strlen($tel) !== 12 || !str_starts_with($tel, '52')) {
            $errores['whatsapp'] = 'Escribe los 10 dígitos del celular, por ejemplo 981 361 9343.';
        } else {
            guardar_ajuste('whatsapp', $tel);
            aviso('Listo: los botones de WhatsApp ahora llegan al ' . telefono_legible() . '.');
            redirigir('/admin/ajustes.php');
        }
    } elseif ($accion === 'mp') {
        $token = trim((string) ($_POST['mp_access_token'] ?? ''));
        if (!preg_match('/^(APP_USR|TEST)-[A-Za-z0-9_-]{20,}$/', $token)) {
            $errores['mp'] = 'Ese no parece un Access Token. Debe empezar con APP_USR- (el de producción).';
        } else {
            guardar_ajuste('mp_access_token', $token);
            [$codigo, $r] = mp_api('GET', '/users/me');
            if ($codigo !== 200) {
                guardar_ajuste('mp_access_token', '');
                $errores['mp'] = 'Mercado Pago no aceptó ese Access Token. Revisa que lo copiaste completo (credenciales de producción).';
            } else {
                $cuenta = (string) ($r['nickname'] ?? $r['email'] ?? '');
                aviso('¡Mercado Pago conectado' . ($cuenta !== '' ? " con la cuenta $cuenta" : '') . '! Ya aparece el botón "Pagar en línea".');
                redirigir('/admin/ajustes.php');
            }
        }
    } elseif ($accion === 'mp_quitar') {
        guardar_ajuste('mp_access_token', '');
        aviso('Mercado Pago desconectado: el botón "Pagar en línea" ya no aparece en la tienda.');
        redirigir('/admin/ajustes.php');
    }
}

$tokenGuardado = (string) cfg('mp_access_token', '');
$titulo = 'Ajustes de la tienda';
$volver = '/admin/';
require APP_DIR . '/vistas/admin-encabezado.php';
?>
<form class="panel" method="post" autocomplete="off">
  <?= csrf_campo() ?>
  <input type="hidden" name="accion" value="whatsapp">
  <h2>📱 WhatsApp de la tienda</h2>
  <p class="hint">A este número llegan los mensajes de Comprar, Apartar y Más info. Ahora es el <b><?= e(telefono_legible()) ?></b>.</p>
  <?php if (!empty($errores['whatsapp'])): ?><div class="error"><p><?= e($errores['whatsapp']) ?></p></div><?php endif; ?>
  <label>Número (10 dígitos)
    <input name="whatsapp" inputmode="tel" value="<?= e(telefono_legible()) ?>" required>
  </label>
  <button class="btn primary block" type="submit">Guardar número</button>
</form>

<section class="panel">
  <h2>💳 Pagos en línea con Mercado Pago</h2>
  <?php if ($tokenGuardado !== ''): ?>
    <p class="hint">✅ <b>Conectado</b> (termina en …<?= e(substr($tokenGuardado, -4)) ?>). En cada producto disponible con precio aparece el botón <b>Pagar en línea</b>. Los pagos aprobados apartan la pieza solos y se ven en <a href="/admin/pagos.php">Pagos en línea</a>.</p>
    <form method="post" data-confirm="¿Desconectar Mercado Pago? El botón Pagar en línea dejará de aparecer.">
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="mp_quitar">
      <button class="btn danger block" type="submit">Desconectar Mercado Pago</button>
    </form>
    <details style="margin-top:12px"><summary>Cambiar el Access Token</summary>
  <?php else: ?>
    <p class="hint">Todavía no está conectado. Cuando tengas tu cuenta de Mercado Pago verificada:</p>
    <ol class="hint">
      <li>Entra a <a href="https://www.mercadopago.com.mx/developers/panel/app" target="_blank" rel="noopener">mercadopago.com.mx/developers</a> y crea una aplicación (Pagos en línea → Checkout Pro).</li>
      <li>En <b>Credenciales de producción</b>, copia el <b>Access Token</b> (empieza con <code>APP_USR-</code>).</li>
      <li>Pégalo aquí abajo y guarda. Solo se guarda en tu servidor; no lo compartas con nadie.</li>
    </ol>
  <?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="mp">
      <?php if (!empty($errores['mp'])): ?><div class="error"><p><?= e($errores['mp']) ?></p></div><?php endif; ?>
      <label>Access Token de producción
        <input type="password" name="mp_access_token" required autocomplete="off" placeholder="APP_USR-…">
      </label>
      <button class="btn primary block" type="submit">Conectar Mercado Pago</button>
    </form>
  <?php if ($tokenGuardado !== ''): ?></details><?php endif; ?>
</section>
<?php require APP_DIR . '/vistas/admin-pie.php';
