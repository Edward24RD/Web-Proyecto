<?php
require __DIR__ . '/../app/administrador.php';
require __DIR__ . '/../app/Empleado.php';
require __DIR__ . '/../app/filtros-solicitudes.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$gestion = new Empleado($conexion);
$empleado = $id ? $gestion->buscar($id) : false;
if (!$empleado) {
    http_response_code(404);
    exit('Empleado no encontrado.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $empleado['activo']) {
    try {
        if ($gestion->desactivar($id)) {
            $_SESSION['aviso_empleado'] = 'Cuenta del empleado desactivada.';
            ir('empleados.php');
        }
        $empleado = $gestion->buscar($id);
        if (!$empleado || !$empleado['activo']) {
            ir('empleados.php');
        }
        http_response_code(409);
        $error = 'La cuenta sigue activa. Reasigna las solicitudes abiertas antes de continuar.';
    } catch (PDOException $fallo) {
        http_response_code(503);
        $error = 'No se pudo desactivar la cuenta. Inténtalo otra vez.';
    }
}
$abiertas = $empleado['activo'] ? $gestion->solicitudesAbiertas($id) : [];
cabecera('Desactivar cuenta de empleado');
?>
<h1>Desactivar cuenta</h1>
<p><strong><?= escapar($empleado['nombre']) ?></strong> · <?= escapar($empleado['correo']) ?></p>
<?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<?php if (!$empleado['activo']): ?>
    <p>Esta cuenta ya está desactivada.</p>
<?php elseif ($abiertas): ?>
    <p>Reasigna estos trabajos abiertos antes de desactivar la cuenta.</p>
    <ul class="clientes">
        <?php foreach ($abiertas as $solicitud): ?>
            <li>
                <a href="solicitud-historial.php?id=<?= (int) $solicitud['id'] ?>">#<?= (int) $solicitud['id'] ?> · <?= escapar($solicitud['servicio']) ?></a>
                <div><?= etiquetaSolicitud($solicitud['estado']) ?></div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p>El empleado perderá el acceso al sistema. Su nombre y sus trabajos seguirán visibles en el historial.</p>
    <form method="post">
        <?php tokenFormulario(); ?>
        <button class="desactivar">Confirmar desactivación</button>
    </form>
<?php endif; ?>
<a href="empleados.php">Volver a empleados</a>
<?php pie(); ?>
