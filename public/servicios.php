<?php
require __DIR__ . '/../app/administrador.php';

$nombre = trim(campo('nombre'));
$descripcion = trim(campo('descripcion'));
$precio = trim(campo('precio'));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (preg_match('/^.{1,100}$/usD', $nombre) !== 1) {
        $error = 'Escribe un nombre de hasta 100 caracteres.';
    } elseif (preg_match('/^.{0,255}$/usD', $descripcion) !== 1) {
        $error = 'La descripción admite hasta 255 caracteres.';
    } elseif (!preg_match('/^[0-9]{1,8}(?:[.,][0-9]{1,2})?$/D', $precio)) {
        $error = 'Escribe un precio entre 0 y 99999999,99, con hasta dos decimales.';
    } else {
        try {
            $guardar = $conexion->prepare('INSERT INTO servicios (nombre, descripcion, precio) VALUES (?, ?, ?)');
            $guardar->execute([$nombre, $descripcion === '' ? null : $descripcion, str_replace(',', '.', $precio)]);
            $_SESSION['aviso_servicio'] = 'Servicio registrado.';
            ir('servicios.php');
        } catch (PDOException $fallo) {
            if (($fallo->errorInfo[1] ?? 0) === 1062) {
                $error = 'Ya hay un servicio con ese nombre.';
            } else {
                http_response_code(503);
                $error = 'No se pudo guardar el servicio. Inténtalo más tarde.';
            }
        }
    }
}

$servicios = $conexion->query('SELECT nombre, descripcion, precio FROM servicios ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC);
cabecera('Servicios');
?>
<h1>Servicios</h1>
<?php mostrarAviso('aviso_servicio'); ?>
<h2>Nuevo servicio</h2>
<?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<form method="post">
    <?php tokenFormulario(); ?>
    <label>Nombre <input name="nombre" maxlength="100" required value="<?= escapar($nombre) ?>"></label>
    <label>Descripción (opcional) <textarea name="descripcion" rows="2" maxlength="255"><?= escapar($descripcion) ?></textarea></label>
    <label>Precio <input name="precio" inputmode="decimal" maxlength="11" placeholder="Ej. 15,00" required value="<?= escapar($precio) ?>"></label>
    <button>Guardar servicio</button>
</form>

<h2>Servicios registrados</h2>
<?php if ($servicios): ?>
    <ul class="catalogo">
        <?php foreach ($servicios as $servicio): ?>
            <li>
                <strong><?= escapar($servicio['nombre']) ?></strong>
                <div>Precio <?= number_format((float) $servicio['precio'], 2, ',', '.') ?></div>
                <?php if ($servicio['descripcion'] !== null): ?><div><?= escapar($servicio['descripcion']) ?></div><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p>Todavía no hay servicios registrados.</p>
<?php endif; ?>
<?php pie(); ?>
