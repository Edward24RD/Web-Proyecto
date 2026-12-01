<?php
require __DIR__ . '/../app/comun.php';

$nombre = trim(campo('nombre'));
$correo = trim(campo('correo'));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clave = campo('clave');
    if (preg_match('/^.{1,100}$/usD', $nombre) !== 1) {
        $error = 'Escribe un nombre de hasta 100 caracteres.';
    } elseif (!correoValido($correo)) {
        $error = 'Escribe un correo válido de hasta 150 caracteres.';
    } elseif (!claveValida($clave)) {
        $error = 'Usa al menos 8 caracteres y un máximo de 72 bytes para la contraseña.';
    } else {
        require_once __DIR__ . '/../app/conexion.php';
        $consulta = $conexion->prepare("INSERT INTO usuarios (nombre, correo, clave_hash, rol) VALUES (?, ?, ?, 'cliente')");
        try {
            $consulta->execute([$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT)]);
            ir('entrar.php?registro=ok');
        } catch (PDOException $fallo) {
            if (($fallo->errorInfo[1] ?? 0) === 1062) {
                $error = 'Ese correo ya tiene una cuenta.';
            } else {
                http_response_code(503);
                $error = 'No se pudo guardar la cuenta. Inténtalo más tarde.';
            }
        }
    }
}
cabecera('Crear cuenta');
?>
<h1>Crear cuenta</h1>
<?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<form method="post">
    <?php tokenFormulario(); ?>
    <label>Nombre <input name="nombre" autocomplete="name" maxlength="100" required value="<?= escapar($nombre) ?>"></label>
    <label>Correo <input type="email" name="correo" autocomplete="email" maxlength="150" required value="<?= escapar($correo) ?>"></label>
    <label>Contraseña <input type="password" name="clave" autocomplete="new-password" minlength="8" maxlength="72" aria-describedby="ayuda-clave" required></label>
    <small id="ayuda-clave">Usa al menos 8 caracteres.</small>
    <button>Crear cuenta</button>
</form>
<p>¿Ya tienes cuenta? <a href="entrar.php">Inicia sesión</a>.</p>
<?php pie(); ?>
