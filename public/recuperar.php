<?php
require __DIR__ . '/../app/comun.php';
header('Cache-Control: no-store');
$enviado = isset($_SESSION['aviso_recuperacion']);
unset($_SESSION['aviso_recuperacion']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim(campo('correo'));
    if (correoValido($correo)) {
        require_once __DIR__ . '/../app/conexion.php';
        require __DIR__ . '/../app/limites-acceso.php';
        require __DIR__ . '/../app/correo.php';
        $usuario = false;
        if (permitirIntento($conexion, 'recuperar', $correo)) {
            $consulta = $conexion->prepare('SELECT id, correo FROM usuarios WHERE correo = ? AND activo = 1');
            $consulta->execute([$correo]);
            $usuario = $consulta->fetch(PDO::FETCH_ASSOC);
        }
        if ($usuario) {
            $codigo = bin2hex(random_bytes(32));
            $hash = hash('sha256', $codigo);
            $guardar = $conexion->prepare(
                'INSERT INTO recuperaciones (usuario_id, codigo_hash, vence_en)
                 VALUES (?, ?, UTC_TIMESTAMP() + INTERVAL 30 MINUTE)
                 ON DUPLICATE KEY UPDATE codigo_hash = ?, vence_en = UTC_TIMESTAMP() + INTERVAL 30 MINUTE'
            );
            $guardar->execute([$usuario['id'], $hash, $hash]);
            $enlace = urlAplicacion() . '/restablecer.php?codigo=' . $codigo;
            $mensaje = "Abre este enlace para elegir una contraseña nueva. Vence en 30 minutos.\r\n\r\n$enlace\r\n";
            if (!enviarCorreo($usuario['correo'], 'Restablecer acceso', $mensaje)) {
                $retirar = $conexion->prepare('DELETE FROM recuperaciones WHERE usuario_id = ? AND codigo_hash = ?');
                $retirar->execute([$usuario['id'], $hash]);
                error_log('No se pudo enviar el correo de recuperación.');
            }
        }
    }
    $_SESSION['aviso_recuperacion'] = true;
    ir('recuperar.php');
}
cabecera('Recuperar contraseña');
?>
<h1>Recuperar contraseña</h1>
<?php if ($enviado): ?>
    <p class="exito" role="status">Si el correo corresponde a una cuenta activa, recibirás un enlace válido durante 30 minutos.</p>
<?php endif; ?>
<form method="post">
    <?php tokenFormulario(); ?>
    <label>Correo <input name="correo" type="email" autocomplete="email" maxlength="150" required></label>
    <button>Enviar enlace</button>
</form>
<a href="entrar.php">Volver a iniciar sesión</a>
<?php pie(); ?>
