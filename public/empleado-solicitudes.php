<?php
require __DIR__ . '/../app/comun.php';
require __DIR__ . '/../app/filtros-solicitudes.php';
$usuarioId = exigirSesion();
$esEmpleado = $rolSesion === 'empleado';
$idPedido = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$esEmpleado && $rolSesion !== 'administrador') {
    http_response_code(403);
    exit('No tienes permiso para consultar estas solicitudes.');
}
$filtro = $esEmpleado ? 'e.usuario_id = ? AND u.activo = 1' : 'e.id = ?';
$consulta = $conexion->prepare(
    'SELECT e.id, u.nombre, u.activo, e.especialidad, e.disponible
     FROM empleados e JOIN usuarios u ON u.id = e.usuario_id WHERE ' . $filtro
);
$consulta->execute([$esEmpleado ? $usuarioId : ($idPedido ?: 0)]);
$empleado = $consulta->fetch(PDO::FETCH_ASSOC);
if ($esEmpleado && (!$empleado || (isset($_GET['id']) && $idPedido !== (int) $empleado['id']))) {
    http_response_code(403);
    exit('No tienes permiso para consultar estas solicitudes.');
}
if (!$empleado) {
    http_response_code(404);
    exit('Empleado no encontrado.');
}
$id = (int) $empleado['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code($esEmpleado ? 400 : 403);
    exit($esEmpleado ? 'Abre la ficha de la solicitud para cambiar su estado.' : 'Solo el empleado responsable puede cambiar el estado.');
}
$filtros = leerFiltrosSolicitudes(false);
$listado = listadoSolicitudes($conexion, $filtros, 's.empleado_id = ?', [$id]);
$rutaLista = 'empleado-solicitudes.php';
$contexto = $esEmpleado ? [] : ['id' => $id];
$mostrarCliente = true;
$mostrarResponsable = false;
$mensajeVacio = 'No hay solicitudes asignadas.';
$titulo = $esEmpleado ? 'Mis solicitudes' : 'Solicitudes asignadas';
cabecera($titulo, true);
?>
<h1><?= $titulo ?></h1>
<p class="acciones">
    <strong><?= escapar($empleado['nombre']) ?></strong>
    <span><?= escapar($empleado['especialidad']) ?></span>
    <?php if (!$empleado['activo']): ?>
        <span class="etiqueta etiqueta-roja">Cuenta desactivada</span>
    <?php elseif ($empleado['disponible']): ?>
        <span class="etiqueta etiqueta-verde">Disponible</span>
    <?php else: ?>
        <span class="etiqueta etiqueta-neutra">No disponible</span>
    <?php endif; ?>
</p>
<?php require __DIR__ . '/../app/listado-solicitudes.php'; ?>
<?php if (!$esEmpleado): ?><a href="empleados.php">Volver a empleados</a><?php endif; ?>
<?php pie(); ?>
