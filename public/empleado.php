<?php
require __DIR__ . '/../app/administrador.php';
require __DIR__ . '/../app/Empleado.php';

$gestionEmpleado = new Empleado($conexion);
$editar = isset($_GET['id']);
$empleado = [];
if ($editar) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $empleado = $id ? $gestionEmpleado->buscar($id) : false;
    if (!$empleado) {
        http_response_code(404);
        cabecera('Empleado no encontrado');
        echo '<h1>Empleado no encontrado</h1><a href="empleados.php">Volver a empleados</a>';
        pie();
        exit;
    }
    if (!$empleado['activo']) {
        http_response_code(409);
        cabecera('Cuenta desactivada');
        echo '<h1>Cuenta desactivada</h1><a href="empleados.php">Volver a empleados</a>';
        pie();
        exit;
    }
}

$nombre = $empleado['nombre'] ?? '';
$correo = $empleado['correo'] ?? '';
$especialidad = $empleado['especialidad'] ?? '';
$disponible = (string) ($empleado['disponible'] ?? 1);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim(campo('nombre'));
    $correo = trim(campo('correo'));
    $especialidad = trim(campo('especialidad'));
    $disponible = campo('disponible');
    $clave = campo('clave');
    if (preg_match('/^.{1,100}$/usD', $nombre) !== 1) {
        $error = 'Escribe un nombre de hasta 100 caracteres.';
    } elseif (!correoValido($correo)) {
        $error = 'Escribe un correo válido de hasta 150 caracteres.';
    } elseif (preg_match('/^.{1,100}$/usD', $especialidad) !== 1) {
        $error = 'Escribe una especialidad de hasta 100 caracteres.';
    } elseif (!in_array($disponible, ['0', '1'], true)) {
        $error = 'Selecciona la disponibilidad del empleado.';
    } elseif (!$editar && !claveValida($clave)) {
        $error = 'Usa al menos 8 caracteres y un máximo de 72 bytes para la contraseña.';
    }

    if ($error === '') {
        try {
            if ($editar) {
                if (!$gestionEmpleado->actualizar($id, $nombre, $correo, $especialidad, $disponible === '1')) {
                    ir('empleado.php?id=' . $id);
                }
            } else {
                $gestionEmpleado->registrar($nombre, $correo, $clave, $especialidad, $disponible === '1');
            }
            $_SESSION['aviso_empleado'] = $editar ? 'Empleado actualizado.' : 'Empleado registrado.';
            ir('empleados.php');
        } catch (PDOException $fallo) {
            if (($fallo->errorInfo[1] ?? 0) === 1062) {
                $error = 'Ese correo ya tiene una cuenta.';
            } else {
                http_response_code(503);
                $error = 'No se pudo guardar el empleado. Inténtalo de nuevo.';
            }
        }
    }
}

$titulo = $editar ? 'Editar empleado' : 'Registrar empleado';
cabecera($titulo);
?>
<h1><?= $titulo ?></h1>
<?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<form method="post">
    <?php tokenFormulario(); ?>
    <label>Nombre <input name="nombre" maxlength="100" required value="<?= escapar($nombre) ?>"></label>
    <label>Correo <input type="email" name="correo" maxlength="150" required value="<?= escapar($correo) ?>"></label>
    <?php if (!$editar): ?>
        <label>Contraseña inicial <input type="password" name="clave" autocomplete="new-password" minlength="8" maxlength="72" aria-describedby="ayuda-clave" required></label>
        <small id="ayuda-clave">Usa al menos 8 caracteres.</small>
    <?php endif; ?>
    <label>Especialidad <input name="especialidad" maxlength="100" required value="<?= escapar($especialidad) ?>"></label>
    <label>Disponibilidad
        <select name="disponible" required>
            <option value="1" <?= $disponible === '1' ? 'selected' : '' ?>>Disponible</option>
            <option value="0" <?= $disponible === '0' ? 'selected' : '' ?>>No disponible</option>
        </select>
    </label>
    <button><?= $editar ? 'Guardar cambios' : 'Guardar empleado' ?></button>
</form>
<a href="empleados.php">Volver a empleados</a>
<?php pie(); ?>
