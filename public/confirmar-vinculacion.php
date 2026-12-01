<?php
require __DIR__ . '/../app/comun.php';
require_once __DIR__ . '/../app/conexion.php';
require __DIR__ . '/../app/vinculacion-cliente.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$codigo = $_GET['codigo'] ?? '';
$hash = is_string($codigo) && preg_match('/^[a-f0-9]{64}$/D', $codigo) ? hash('sha256', $codigo) : null;
$confirmada = isset($_SESSION['vinculacion_confirmada']);
unset($_SESSION['vinculacion_confirmada']);
$valido = $hash !== null && vinculacionVigente($conexion, $hash);
$error = '';
if ($valido && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (confirmarVinculacion($conexion, $hash)) {
            $_SESSION['vinculacion_confirmada'] = true;
            ir('confirmar-vinculacion.php');
        }
        $valido = false;
    } catch (PDOException $fallo) {
        if (($fallo->errorInfo[1] ?? 0) === 1062) {
            $valido = false;
        } else {
            http_response_code(503);
            $error = 'No se pudo confirmar la vinculación. Inténtalo más tarde.';
        }
    }
}

cabecera('Confirmar vinculación');
?>
<h1>Confirmar vinculación</h1>
<?php if ($confirmada): ?>
    <p class="exito" role="status">Tu cuenta ya está vinculada. Puedes consultar tus solicitudes anteriores.</p>
    <a class="boton" href="solicitudes.php">Ir a Mis solicitudes</a>
<?php elseif ($valido): ?>
    <p>Confirma para que los pedidos de tu ficha aparezcan en la cuenta que recibió este correo.</p>
    <?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
    <form method="post">
        <?php tokenFormulario(); ?>
        <button>Confirmar vinculación</button>
    </form>
<?php else: ?>
    <p>El enlace ya no está disponible. Si sigues necesitando vincular tu ficha, pide a soporte un enlace nuevo.</p>
    <a href="entrar.php">Ir a iniciar sesión</a>
<?php endif; ?>
<?php pie(); ?>
