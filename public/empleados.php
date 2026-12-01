<?php
require __DIR__ . '/../app/administrador.php';
require __DIR__ . '/../app/paginacion.php';

$busqueda = trim(filter_input(INPUT_GET, 'q') ?? '');
$opciones = ['disponible' => 'Disponible', 'no-disponible' => 'No disponible', 'desactivada' => 'Cuenta desactivada'];
$disponibilidad = filter_input(INPUT_GET, 'disponibilidad') ?? '';
if (!isset($opciones[$disponibilidad])) {
    $disponibilidad = '';
}
$desde = " FROM empleados e JOIN usuarios u ON u.id = e.usuario_id WHERE u.rol = 'empleado'";
$parametros = [];
if ($busqueda !== '') {
    $desde .= ' AND INSTR(u.nombre, ?)';
    $parametros[] = $busqueda;
}
$desde .= match ($disponibilidad) {
    'disponible' => ' AND u.activo = 1 AND e.disponible = 1',
    'no-disponible' => ' AND u.activo = 1 AND e.disponible = 0',
    'desactivada' => ' AND u.activo = 0',
    default => '',
};
$listado = paginar(
    $conexion, 'SELECT COUNT(*)' . $desde,
    'SELECT e.id, u.nombre, u.correo, u.activo, e.especialidad, e.disponible' . $desde . ' ORDER BY u.nombre, e.id',
    $parametros
);
[$empleados] = $listado;
$filtrosActivos = $busqueda !== '' || $disponibilidad !== '';
cabecera('Empleados', true);
?>
<div class="encabezado-pagina">
    <h1>Empleados</h1>
    <a class="boton" href="empleado.php">Registrar empleado</a>
</div>
<?php mostrarAviso('aviso_empleado'); ?>
<form class="buscador-listado buscador-empleados" method="get" action="empleados.php" role="search">
    <label>Buscar por nombre <input type="search" name="q" value="<?= escapar($busqueda) ?>"></label>
    <label>Disponibilidad
        <select name="disponibilidad">
            <option value="">Todos los empleados</option>
            <?php foreach ($opciones as $valor => $etiqueta): ?>
                <option value="<?= escapar($valor) ?>" <?= $valor === $disponibilidad ? 'selected' : '' ?>><?= escapar($etiqueta) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <div class="acciones">
        <button class="boton-secundario"><i data-lucide="search" aria-hidden="true"></i> Buscar</button>
        <?php if ($filtrosActivos): ?><a href="empleados.php">Limpiar filtros</a><?php endif; ?>
    </div>
</form>
<?php if (!$empleados): ?>
    <p><?= $filtrosActivos ? 'No se encontraron empleados.' : 'Todavía no hay empleados registrados.' ?></p>
<?php else: ?>
    <table class="tabla-listado" role="table" aria-label="Listado de empleados">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col">Empleado</th><th scope="col">Especialidad</th>
                <th scope="col">Disponibilidad</th><th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody role="rowgroup">
        <?php foreach ($empleados as $empleado): ?>
            <?php $estado = !$empleado['activo'] ? 'desactivada' : ($empleado['disponible'] ? 'disponible' : 'no-disponible'); ?>
            <tr role="row">
                <td class="fila-titulo" role="cell">
                    <?= escapar($empleado['nombre']) ?>
                    <span class="fila-secundaria"><?= escapar($empleado['correo']) ?></span>
                </td>
                <td role="cell"><span class="dato-movil" aria-hidden="true">Especialidad</span><?= escapar($empleado['especialidad']) ?></td>
                <td role="cell"><span class="dato-movil" aria-hidden="true">Disponibilidad</span>
                    <span class="etiqueta <?= $estado === 'disponible' ? 'etiqueta-verde' : ($estado === 'desactivada' ? 'etiqueta-roja' : 'etiqueta-neutra') ?>"><?= escapar($opciones[$estado]) ?></span>
                </td>
                <td class="fila-opciones" role="cell"><div class="acciones">
                    <?php if ($empleado['activo']): ?>
                        <a href="empleado.php?id=<?= (int) $empleado['id'] ?>">Editar</a>
                        <a href="empleado-desactivar.php?id=<?= (int) $empleado['id'] ?>">Desactivar cuenta</a>
                    <?php endif; ?>
                    <a href="empleado-solicitudes.php?id=<?= (int) $empleado['id'] ?>">Solicitudes asignadas</a>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php mostrarPaginacion($listado, 'empleados.php', ['q' => $busqueda, 'disponibilidad' => $disponibilidad], 'Páginas de empleados'); ?>
<?php endif; ?>
<?php pie(); ?>
