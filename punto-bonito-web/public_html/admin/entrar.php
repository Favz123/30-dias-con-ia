<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../../app/bootstrap.php') ? __DIR__ . '/../../app/bootstrap.php' : __DIR__ . '/../app/bootstrap.php';
iniciar_sesion();

if (usuario_actual()) {
    redirigir('/admin/');
}
if ((int) db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() === 0) {
    redirigir('/admin/instalar.php');
}

$error = '';
$usuario = '';
$espera = espera_intentos('entrar');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $clave = (string) ($_POST['clave'] ?? '');

    if ($espera > 0) {
        $error = "Demasiados intentos. Espera $espera segundos.";
    } else {
        $st = db()->prepare('SELECT id, usuario, clave_hash FROM usuarios WHERE usuario = :u');
        $st->execute([':u' => $usuario]);
        $fila = $st->fetch();
        if ($fila && password_verify($clave, $fila['clave_hash'])) {
            limpiar_intentos('entrar');
            $hash = password_needs_rehash($fila['clave_hash'], PASSWORD_DEFAULT) ? cambiar_clave((int) $fila['id'], $clave) : $fila['clave_hash'];
            abrir_sesion((int) $fila['id'], $fila['usuario'], $hash);
            redirigir('/admin/');
        }
        registrar_fallo('entrar');   // espera 1 s y cuenta el fallo (en la sesión y por conexión)
        $error = 'Usuario o contraseña incorrectos.';
    }
}

$titulo = 'Entrar';
require APP_DIR . '/vistas/admin-encabezado.php';
?>
<form class="panel narrow" method="post">
  <?= csrf_campo() ?>
  <div class="login-logo"><img src="/assets/img/logo.webp" width="120" height="120" alt="Punto Bonito"></div>
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <label>Usuario
    <input name="usuario" value="<?= e($usuario) ?>" required autocapitalize="none" autocomplete="username">
  </label>
  <label>Contraseña
    <input type="password" name="clave" required autocomplete="current-password">
  </label>
  <button class="btn primary block" type="submit">Entrar</button>
  <p class="hint center">¿Olvidaste tu contraseña? Pide a otra persona con acceso que te ponga una nueva, o usa la <a href="/admin/recuperar.php">recuperación de emergencia</a>.</p>
</form>
<?php require APP_DIR . '/vistas/admin-pie.php';
