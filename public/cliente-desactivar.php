<?php
require __DIR__ . '/../app/administrador.php';
require __DIR__ . '/../app/ficha.php';

$cliente = cargarFicha($conexion);
$volver = 'clientes.php?q=' . rawurlencode($cliente['identificacion']);
$accion = $_GET['accion'] ?? 'desactivar';
if (!in_array($accion, ['desactivar', 'reactivar'], true)) {
    http_response_code(400);
    exit('Acción desconocida.');
}
$reactivar = $accion === 'reactivar';
$estado = $reactivar ? 1 : 0;
$titulo = $reactivar ? 'Reactivar cliente' : 'Desactivar cliente';
$yaAplicado = $reactivar ? 'La ficha ya está activa.' : 'La ficha ya estaba desactivada.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conexion->beginTransaction();
    try {
        $cambio = $conexion->prepare('UPDATE clientes SET activo = ? WHERE id = ? AND activo <> ?');
        $cambio->execute([$estado, $cliente['id'], $estado]);
        if (!$reactivar) {
            $retirar = $conexion->prepare('DELETE FROM vinculaciones_clientes WHERE cliente_id = ?');
            $retirar->execute([$cliente['id']]);
        }
        $conexion->commit();
        $aviso = $reactivar ? 'Ficha reactivada.' : 'Ficha desactivada.';
        $_SESSION['aviso_cliente'] = $cambio->rowCount() ? $aviso : $yaAplicado;
        ir($volver);
    } catch (PDOException $fallo) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        http_response_code(503);
        $error = 'No se pudo cambiar el estado de la ficha. Inténtalo más tarde.';
    }
}

cabecera($titulo);
?>
<h1><?= $titulo ?></h1>
<?php if (isset($error)): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<p><strong><?= escapar($cliente['nombre']) ?></strong> · <?= escapar($cliente['identificacion']) ?></p>
<?php if ((int) $cliente['activo'] !== $estado): ?>
    <p><?= $reactivar ? 'Podrás volver a editar esta ficha. Se conservarán sus solicitudes e historial.' : 'La ficha seguirá en el listado con sus solicitudes e historial. Al desactivarla se cerrará la edición.' ?></p>
    <form method="post">
        <?php tokenFormulario(); ?>
        <div class="acciones">
            <a href="<?= escapar($volver) ?>">Cancelar</a>
            <button class="<?= $reactivar ? '' : 'desactivar' ?>"><?= $reactivar ? 'Confirmar reactivación' : 'Confirmar desactivación' ?></button>
        </div>
    </form>
<?php else: ?>
    <p><?= $yaAplicado ?></p>
    <a href="<?= escapar($volver) ?>">Volver a clientes</a>
<?php endif; ?>
<?php pie(); ?>
