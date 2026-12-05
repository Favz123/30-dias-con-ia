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
            $errores['mp'] = 'Ese no parece un Access Token. Debe empezar con APP_USR- o TEST-.';
        } else {
            $anterior = (string) cfg('mp_access_token', '');
            guardar_ajuste('mp_access_token', $token);
            [$codigo, $r] = mp_api('GET', '/users/me');
            if ($codigo !== 200) {
                guardar_ajuste('mp_access_token', $anterior);
                $errores['mp'] = 'Mercado Pago no aceptó ese Access Token. Revisa que lo copiaste completo.';
            } else {
                // Es de prueba si así lo marcó ella, si empieza con TEST- o si la cuenta es un usuario de prueba.
                $cuentaDePrueba = in_array('test_user', (array) ($r['tags'] ?? []), true);
                $esPrueba = ($_POST['mp_modo'] ?? '') === 'prueba' || str_starts_with($token, 'TEST-') || $cuentaDePrueba;
                // Para probar, la tienda debe cobrar con el VENDEDOR DE PRUEBA. Si el token APP_USR- es de la cuenta
                // real, Mercado Pago rechaza el pago con "Una de las partes ... es de prueba".
                if ($esPrueba && !$cuentaDePrueba && str_starts_with($token, 'APP_USR-')) {
                    guardar_ajuste('mp_access_token', $anterior);
                    $errores['mp'] = 'Ese Access Token es de tu cuenta REAL (' . ((string) ($r['nickname'] ?? 'sin nombre')) . '), no del vendedor de prueba. '
                        . 'Para la prueba: entra a Mercado Pago Developers con el usuario y contraseña del VENDEDOR de prueba (en una ventana de incógnito), '
                        . 'abre su aplicación y copia el Access Token de sus credenciales de producción.';
                }
            }
            if (empty($errores['mp']) && $codigo === 200) {
                guardar_ajuste('mp_modo', $esPrueba ? 'prueba' : 'real');
                $cuenta = (string) ($r['nickname'] ?? $r['email'] ?? '');
                aviso($esPrueba
                    ? '🧪 Mercado Pago conectado en MODO PRUEBA' . ($cuenta !== '' ? " ($cuenta)" : '') . '. El botón "Pagar en línea" solo lo ves tú mientras tengas el panel abierto en este navegador.'
                    : '¡Mercado Pago conectado' . ($cuenta !== '' ? " con la cuenta $cuenta" : '') . '! Ya aparece el botón "Pagar en línea" para todas.');
                redirigir('/admin/ajustes.php');
            }
        }
    } elseif ($accion === 'correo') {
        $correo = trim(mb_substr((string) ($_POST['correo_avisos'] ?? ''), 0, 120));
        if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'Ese correo no parece válido. Ejemplo: tunombre@gmail.com';
        } else {
            guardar_ajuste('correo_avisos', $correo);
            aviso($correo !== '' ? "Listo: cada venta en línea te llegará a $correo." : 'Ya no se mandarán correos de las ventas.');
            redirigir('/admin/ajustes.php');
        }
    } elseif ($accion === 'correo_prueba') {
        $correo = (string) ajuste('correo_avisos');
        $ok = $correo !== '' && enviar_correo($correo, 'Correo de prueba · Punto Bonito',
            "¡Hola! Este es un correo de prueba de tu tienda.\n\nAsí te llegará el aviso cada vez que alguien pague en línea, con los productos, el total, su nombre y su WhatsApp.\n\n" . url('/admin/pagos.php') . "\n");
        aviso($ok ? "Correo de prueba enviado a $correo. Si no lo ves en unos minutos, revisa Spam o Promociones." : 'No se pudo enviar el correo de prueba. Revisa la dirección.', $ok ? 'ok' : 'error');
        redirigir('/admin/ajustes.php');
    } elseif ($accion === 'mp_revisar') {
        // Crea un cobro de $10 sin producto para ver si Mercado Pago acepta la orden y con qué vendedor.
        [$cod, $r] = mp_api('POST', '/checkout/preferences', [
            'items' => [['id' => 'PRUEBA', 'title' => 'Prueba de Punto Bonito', 'quantity' => 1, 'currency_id' => 'MXN', 'unit_price' => 10.0]],
            'back_urls' => ['success' => url('/pago.php?r=aprobado'), 'pending' => url('/pago.php?r=pendiente'), 'failure' => url('/pago.php?r=fallido')],
            'auto_return' => 'approved',
            'external_reference' => 'PRUEBA-' . time(),
            'notification_url' => url('/mp-aviso.php'),
        ]);
        if ($cod >= 200 && $cod < 300 && !empty($r['init_point'])) {
            $_SESSION['mp_revision'] = ['ok' => true, 'vendedor' => (string) ($r['collector_id'] ?? ''),
                'liga' => str_starts_with((string) cfg('mp_access_token', ''), 'TEST-') && !empty($r['sandbox_init_point']) ? $r['sandbox_init_point'] : $r['init_point']];
            aviso('Mercado Pago aceptó crear un cobro de prueba de $10. Ábrelo abajo para probar el pago.');
        } else {
            mp_anotar_error('crear el cobro de revisión', $cod, $r);
            $_SESSION['mp_revision'] = ['ok' => false];
            aviso('Mercado Pago NO aceptó crear el cobro. Mira el último error abajo.', 'error');
        }
        redirigir('/admin/ajustes.php');
    } elseif ($accion === 'carrito') {
        $publico = ($_POST['carrito'] ?? '') === 'publico';
        guardar_ajuste('carrito', $publico ? 'publico' : '');
        aviso($publico ? '🛒 Listo: el carrito ya lo ven todas tus clientas.' : 'El carrito quedó oculto: solo tú lo ves (vista previa).');
        redirigir('/admin/ajustes.php');
    } elseif ($accion === 'efecto') {
        $elegido = (string) ($_POST['efecto'] ?? '');
        $elegido = isset(EFECTOS[$elegido]) ? $elegido : 'apagado';
        guardar_ajuste('efecto', $elegido);
        aviso($elegido === 'apagado' ? 'Los efectos quedaron apagados.' : 'Listo: ya está puesto el efecto ' . EFECTOS[$elegido] . '.');
        redirigir('/admin/ajustes.php');
    } elseif ($accion === 'analytics') {
        $ga = strtoupper(preg_replace('/\s+/', '', (string) ($_POST['ga_id'] ?? '')));
        if ($ga !== '' && !preg_match('/^G-[A-Z0-9]{4,20}$/', $ga)) {
            $errores['ga'] = 'Ese no parece un ID de medición. Empieza con G- y sigue con letras y números, por ejemplo G-AB12CD34EF.';
        } else {
            guardar_ajuste('ga_id', $ga);
            aviso($ga !== '' ? "📊 Listo: Google Analytics ($ga) ya cuenta las visitas de la tienda." : 'Google Analytics quedó apagado.');
            redirigir('/admin/ajustes.php');
        }
    } elseif ($accion === 'mp_quitar') {
        guardar_ajuste('mp_access_token', '');
        guardar_ajuste('mp_modo', '');
        aviso('Mercado Pago desconectado: el botón "Pagar en línea" ya no aparece en la tienda.');
        redirigir('/admin/ajustes.php');
    }
}

$tokenGuardado = (string) cfg('mp_access_token', '');
// En modo prueba revisamos con qué cuenta está conectado, para avisar si es la real (el error más común).
$cuentaConectada = null;
if ($tokenGuardado !== '' && mp_modo_prueba()) {
    [$cod, $yo] = mp_api('GET', '/users/me');
    if ($cod === 200) {
        $cuentaConectada = ['nombre' => (string) ($yo['nickname'] ?? ''), 'id' => (string) ($yo['id'] ?? ''), 'prueba' => in_array('test_user', (array) ($yo['tags'] ?? []), true)];
    }
}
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

<form class="panel" method="post" autocomplete="off">
  <?= csrf_campo() ?>
  <input type="hidden" name="accion" value="correo">
  <h2>📧 Aviso de ventas por correo</h2>
  <p class="hint">Cada vez que alguien pague en línea te llega un correo con los productos, el total, su nombre, su WhatsApp y su nota.</p>
  <?php if (!empty($errores['correo'])): ?><div class="error"><p><?= e($errores['correo']) ?></p></div><?php endif; ?>
  <label>Tu correo
    <input type="email" name="correo_avisos" value="<?= e((string) ajuste('correo_avisos')) ?>" placeholder="tunombre@gmail.com" autocomplete="email">
  </label>
  <button class="btn primary block" type="submit">Guardar correo</button>
</form>
<?php if ((string) ajuste('correo_avisos') !== ''): ?>
<form class="panel" method="post" style="margin-top:-8px">
  <?= csrf_campo() ?>
  <input type="hidden" name="accion" value="correo_prueba">
  <button class="btn block" type="submit">Mandarme un correo de prueba</button>
</form>
<?php endif; ?>

<form class="panel" method="post">
  <?= csrf_campo() ?>
  <input type="hidden" name="accion" value="carrito">
  <h2>🛒 Carrito de compras</h2>
  <?php if (ajuste('carrito') === 'publico'): ?>
    <p class="hint">✅ <b>Visible para todas.</b> Tus clientas pueden juntar varios productos y pagarlos juntos con Mercado Pago o mandar el pedido por WhatsApp.</p>
    <input type="hidden" name="carrito" value="">
    <button class="btn block" type="submit">Ocultar el carrito (volver a vista previa)</button>
  <?php else: ?>
    <p class="hint">👀 <b>Vista previa:</b> solo tú lo ves mientras tengas el panel abierto en este navegador. Abre la <a href="/" target="_blank" rel="noopener">tienda</a>, agrega productos y revisa cómo funciona.</p>
    <input type="hidden" name="carrito" value="publico">
    <button class="btn primary block" type="submit">Mostrar el carrito a todas</button>
  <?php endif; ?>
</form>

<form class="panel" method="post">
  <?= csrf_campo() ?>
  <input type="hidden" name="accion" value="efecto">
  <h2>✨ Efecto de temporada</h2>
  <p class="hint">Figuritas que caen suavemente sobre tu tienda. No tapan botones. Elige una para cada temporada o apágalas.</p>
  <?php $efectoAhora = efecto_actual(); ?>
  <div class="efectos">
    <?php foreach (EFECTOS + ['apagado' => '🚫 Apagado'] as $clave => $nombre): ?>
    <label><input type="radio" name="efecto" value="<?= e($clave) ?>"<?= ($clave === $efectoAhora || ($clave === 'apagado' && $efectoAhora === '')) ? ' checked' : '' ?>> <?= e($nombre) ?></label>
    <?php endforeach; ?>
  </div>
  <button class="btn primary block" type="submit">Guardar efecto</button>
</form>

<form class="panel" method="post" autocomplete="off">
  <?= csrf_campo() ?>
  <input type="hidden" name="accion" value="analytics">
  <h2>📊 Estadísticas con Google Analytics</h2>
  <?php if (ga_id()): ?>
    <p class="hint">✅ <b>Activado</b> con <b><?= e(ga_id()) ?></b>. Mira tus visitas en <a href="https://analytics.google.com/" target="_blank" rel="noopener">analytics.google.com</a> (Informes). Tus propias visitas, con el panel abierto en este navegador, no se cuentan.</p>
  <?php else: ?>
    <p class="hint">Para saber cuántas personas entran, de dónde vienen (Instagram, WhatsApp, Google) y qué productos ven:</p>
    <ol class="hint">
      <li>Entra a <a href="https://analytics.google.com/" target="_blank" rel="noopener">analytics.google.com</a> con tu cuenta de Google y toca <b>Empezar a medir</b>.</li>
      <li>Nombre de la cuenta: <b>Punto Bonito</b>. Nombre de la propiedad: <b>puntobonito.store</b>, zona horaria México y moneda peso mexicano.</li>
      <li>Cuando pregunte la plataforma, elige <b>Web</b>, escribe <b>puntobonito.store</b> y crea el flujo.</li>
      <li>Copia el <b>ID de medición</b> (empieza con <b>G-</b>) y pégalo aquí abajo. No hace falta copiar ningún código.</li>
    </ol>
  <?php endif; ?>
  <?php if (!empty($errores['ga'])): ?><div class="error"><p><?= e($errores['ga']) ?></p></div><?php endif; ?>
  <label>ID de medición
    <input name="ga_id" value="<?= e((string) ajuste('ga_id')) ?>" placeholder="G-AB12CD34EF" autocapitalize="characters" spellcheck="false">
  </label>
  <button class="btn primary block" type="submit"><?= ga_id() ? 'Guardar cambios' : 'Activar estadísticas' ?></button>
  <?php if (ga_id()): ?><p class="hint" style="margin-top:8px">Para apagarlo, borra el ID y guarda.</p><?php endif; ?>
</form>

<section class="panel">
  <h2>💳 Pagos en línea con Mercado Pago</h2>
  <?php if ($tokenGuardado !== '' && mp_modo_prueba()): ?>
    <p class="aviso-wa">🧪 <b>Modo prueba</b> (termina en …<?= e(substr($tokenGuardado, -4)) ?>). Las clientas <b>no</b> ven el botón Pagar en línea; solo tú, con el panel abierto en este navegador.</p>
    <?php if ($cuentaConectada && !$cuentaConectada['prueba'] && str_starts_with($tokenGuardado, 'APP_USR-')): ?>
      <div class="error"><p>⚠️ El token guardado es de tu cuenta <b>real</b> (<?= e($cuentaConectada['nombre']) ?>), por eso Mercado Pago dice “Una de las partes con la que intentas hacer el pago es de prueba”. Cámbialo abajo por el Access Token de la aplicación del <b>vendedor de prueba</b>.</p></div>
    <?php elseif ($cuentaConectada): ?>
      <p class="hint">Cuenta conectada: <b><?= e($cuentaConectada['nombre']) ?></b> (ID <?= e($cuentaConectada['id']) ?>)<?= $cuentaConectada['prueba'] ? ' · vendedor de prueba ✅' : '' ?>.</p>
    <?php endif; ?>
    <div class="revisar-mp" style="background:#f6f1ff;border-radius:14px;padding:12px;margin:10px 0">
      <b>🔎 Revisar la conexión</b>
      <?php $rev = $_SESSION['mp_revision'] ?? null; unset($_SESSION['mp_revision']); ?>
      <?php if ($rev && $rev['ok']): ?>
        <p class="hint">✅ Mercado Pago aceptó el cobro (vendedor ID <?= e($rev['vendedor']) ?>). Ábrelo en una <b>ventana de incógnito</b>, entra con el <b>comprador de prueba</b> y paga con la tarjeta de prueba y titular APRO:</p>
        <p><a class="btn block" href="<?= e($rev['liga']) ?>" target="_blank" rel="noopener">Abrir cobro de prueba de $10</a></p>
      <?php endif; ?>
      <?php if ((string) ajuste('mp_ultimo_error') !== ''): ?>
        <p class="hint">Último error de Mercado Pago: <code><?= e((string) ajuste('mp_ultimo_error')) ?></code></p>
      <?php endif; ?>
      <form method="post">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="mp_revisar">
        <button class="btn block" type="submit">Crear un cobro de prueba de $10</button>
      </form>
    </div>
    <ol class="hint">
      <li>Abre un producto de la tienda <b>en este mismo navegador</b> y toca <b>💳 Pagar en línea</b>. Llena tu nombre y WhatsApp.</li>
      <li>En Mercado Pago entra con tu <b>usuario de prueba comprador</b> (si te lo pide) y paga con una tarjeta de prueba, por ejemplo Mastercard <code>5474 9254 3267 0366</code>, CVV <code>123</code>, vencimiento <code>11/30</code>, y como nombre del titular escribe <code>APRO</code> (pago aprobado) u <code>OTHE</code> (pago rechazado).</li>
      <li>Al volver, revisa <a href="/admin/pagos.php">Pagos en línea</a>: debe salir el pago con tus datos y la pieza apartada. Después usa <b>Liberar 1</b> en ese producto para devolverla.</li>
      <li>Cuando Mercado Pago te active las credenciales de producción, pega aquí el Access Token de producción y elige “De producción”.</li>
    </ol>
    <form method="post" data-confirm="¿Desconectar Mercado Pago?">
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="mp_quitar">
      <button class="btn danger block" type="submit">Desconectar Mercado Pago</button>
    </form>
    <details open style="margin-top:12px"><summary>Cambiar al Access Token de producción</summary>
  <?php elseif ($tokenGuardado !== ''): ?>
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
      <li>Primero haz la prueba: copia el <b>Access Token de prueba</b> (en tu aplicación, o en la de tu usuario de prueba vendedor), elige “De prueba” y pégalo aquí.</li>
      <li>Cuando tengas las <b>Credenciales de producción</b>, pega ese Access Token y elige “De producción”.</li>
      <li>Pégalo aquí abajo y guarda. Solo se guarda en tu servidor; no lo compartas con nadie.</li>
    </ol>
  <?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="mp">
      <?php if (!empty($errores['mp'])): ?><div class="error"><p><?= e($errores['mp']) ?></p></div><?php endif; ?>
      <fieldset class="modo-mp" style="border:0;padding:0;margin:0 0 10px">
        <legend style="font-weight:800;margin-bottom:6px">¿Qué credenciales vas a pegar?</legend>
        <label style="display:flex;gap:8px;align-items:center"><input type="radio" name="mp_modo" value="prueba" <?= !mp_modo_prueba() && $tokenGuardado !== '' ? '' : 'checked' ?>> 🧪 De prueba (para probar antes de cobrar de verdad)</label>
        <label style="display:flex;gap:8px;align-items:center"><input type="radio" name="mp_modo" value="real" <?= !mp_modo_prueba() && $tokenGuardado !== '' ? 'checked' : '' ?>> ✅ De producción (cobros reales)</label>
      </fieldset>
      <label>Access Token
        <input type="password" name="mp_access_token" required autocomplete="off" placeholder="APP_USR-… o TEST-…">
      </label>
      <button class="btn primary block" type="submit">Conectar Mercado Pago</button>
    </form>
  <?php if ($tokenGuardado !== ''): ?></details><?php endif; ?>
</section>
<?php require APP_DIR . '/vistas/admin-pie.php';
