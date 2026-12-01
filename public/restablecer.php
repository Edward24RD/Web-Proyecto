<?php
require __DIR__ . '/../app/comun.php';
require_once __DIR__ . '/../app/conexion.php';
require __DIR__ . '/../app/limites-acceso.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$codigo = $_GET['codigo'] ?? '';
$valido = false;
$error = '';
if (is_string($codigo) && preg_match('/^[a-f0-9]{64}$/D', $codigo)) {
    $hash = hash('sha256', $codigo);
    $buscar = $conexion->prepare(
        'SELECT r.usuario_id, u.correo FROM recuperaciones r JOIN usuarios u ON u.id = r.usuario_id
         WHERE r.codigo_hash = ? AND r.vence_en > UTC_TIMESTAMP() AND u.activo = 1'
    );
    $buscar->execute([$hash]);
    $usuario = $buscar->fetch(PDO::FETCH_ASSOC);
    $valido = $usuario !== false;
}
if ($valido && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $clave = campo('clave');
    if (!claveValida($clave)) {
        $error = 'Usa al menos 8 caracteres y un máximo de 72 bytes.';
    } elseif ($clave !== campo('confirmar_clave')) {
        $error = 'Las contraseñas deben coincidir.';
    } else {
        $nueva = password_hash($clave, PASSWORD_DEFAULT);
        try {
            $conexion->beginTransaction();
            // Solo la petición que consume el enlace puede guardar la contraseña.
            $consumir = $conexion->prepare('DELETE FROM recuperaciones WHERE codigo_hash = ? AND vence_en > UTC_TIMESTAMP()');
            $consumir->execute([$hash]);
            if ($consumir->rowCount() === 1) {
                $cambiar = $conexion->prepare('UPDATE usuarios SET clave_hash = ? WHERE id = ? AND activo = 1');
                $cambiar->execute([$nueva, $usuario['usuario_id']]);
                if ($cambiar->rowCount() === 1) {
                    limpiarIntentosIngreso($conexion, $usuario['correo']);
                    $conexion->commit();
                    unset($_SESSION['usuario_id'], $_SESSION['marca_sesion']);
                    session_regenerate_id(true);
                    $_SESSION['token'] = bin2hex(random_bytes(32));
                    $_SESSION['clave_restablecida'] = true;
                    ir('entrar.php');
                }
            }
            $conexion->rollBack();
            $valido = false;
        } catch (PDOException $fallo) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            http_response_code(503);
            $error = 'No se pudo guardar la contraseña. Inténtalo otra vez.';
        }
    }
}
cabecera('Elegir contraseña nueva');
?>
<h1>Elegir contraseña nueva</h1>
<?php if ($valido): ?>
    <?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
    <form method="post">
        <?php tokenFormulario(); ?>
        <label>Nueva contraseña <input type="password" name="clave" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        <label>Confirmar contraseña <input type="password" name="confirmar_clave" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        <button>Guardar contraseña</button>
    </form>
<?php else: ?>
    <p>El enlace ya no está disponible. Solicita otro para continuar.</p>
    <a href="recuperar.php">Solicitar otro enlace</a>
<?php endif; ?>
<?php pie(); ?>
