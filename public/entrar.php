<?php
require __DIR__ . '/../app/comun.php';

$correo = trim(campo('correo'));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/conexion.php';
    require __DIR__ . '/../app/limites-acceso.php';
    if (!permitirIntento($conexion, 'ingreso', $correo)) {
        http_response_code(429);
        $error = 'Demasiados intentos. Espera unos minutos antes de volver a intentar.';
    } else {
        $consulta = $conexion->prepare('SELECT id, clave_hash FROM usuarios WHERE correo = ? AND activo = 1');
        $consulta->execute([$correo]);
        $usuario = $consulta->fetch(PDO::FETCH_ASSOC);
        $clave = campo('clave');
        if ($usuario && strlen($clave) <= 72 && !str_contains($clave, "\0") && password_verify($clave, $usuario['clave_hash'])) {
            limpiarIntentosIngreso($conexion, $correo);
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['marca_sesion'] = hash('sha256', $usuario['clave_hash']);
            $_SESSION['token'] = bin2hex(random_bytes(32));
            ir('cuenta.php');
        }
        $error = 'El correo o la contraseña son incorrectos.';
    }
}
cabecera('Iniciar sesión');
?>
<div class="acceso-icono" aria-hidden="true"><i data-lucide="lock-keyhole"></i></div>
<h1>Iniciar sesión</h1>
<?php if (isset($_SESSION['clave_restablecida'])): ?>
    <p class="exito" role="status">Contraseña actualizada. Ya puedes iniciar sesión.</p>
    <?php unset($_SESSION['clave_restablecida']); ?>
<?php endif; ?>
<?php if (isset($_GET['registro']) && $_GET['registro'] === 'ok' && !$error): ?>
    <p role="status">Cuenta creada. Ya puedes iniciar sesión.</p>
<?php endif; ?>
<?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<form method="post" action="entrar.php">
    <?php tokenFormulario(); ?>
    <label>Correo <input type="email" name="correo" autocomplete="username" maxlength="150" required value="<?= escapar($correo) ?>"></label>
    <label>Contraseña <input type="password" name="clave" autocomplete="current-password" required></label>
    <button>Entrar</button>
</form>
<p class="enlaces-acceso">¿Primera visita? <a href="registro.php">Crea una cuenta</a>.</p>
<p class="enlaces-acceso"><a href="recuperar.php">¿Olvidaste tu contraseña?</a></p>
<?php pie(); ?>
