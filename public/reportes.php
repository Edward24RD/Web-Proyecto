<?php
require __DIR__ . '/../app/administrador.php';
require __DIR__ . '/../app/filtros-solicitudes.php';

// Todas las cifras de la página corresponden a la misma lectura de MySQL.
$conexion->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
$conexion->beginTransaction();
$totalClientes = (int) $conexion->query('SELECT COUNT(*) FROM clientes')->fetchColumn();
$estados = array_fill_keys(ESTADOS_SOLICITUD, 0);
$conteos = $conexion->query('SELECT estado, COUNT(*) FROM solicitudes GROUP BY estado')->fetchAll(PDO::FETCH_KEY_PAIR);
foreach ($conteos as $estado => $total) {
    $estados[$estado] = (int) $total;
}
$totalSolicitudes = array_sum($estados);
$servicios = $conexion->query(
    'SELECT v.nombre, COUNT(s.id) AS total
     FROM servicios v LEFT JOIN solicitudes s ON s.servicio_id = v.id
     GROUP BY v.id, v.nombre ORDER BY total DESC, v.nombre'
)->fetchAll(PDO::FETCH_ASSOC);
$empleados = $conexion->query(
    "SELECT u.nombre, e.especialidad, COUNT(s.id) AS asignadas,
            COUNT(CASE WHEN s.estado = 'Finalizada' THEN 1 END) AS finalizadas
     FROM empleados e JOIN usuarios u ON u.id = e.usuario_id
     LEFT JOIN solicitudes s ON s.empleado_id = e.id
     GROUP BY e.id, u.nombre, e.especialidad
     ORDER BY finalizadas DESC, asignadas DESC, u.nombre, e.id"
)->fetchAll(PDO::FETCH_ASSOC);
$conexion->commit();

$maxServicio = max([1, ...array_map('intval', array_column($servicios, 'total'))]);
$maxEmpleado = max([1, ...array_map('intval', array_column($empleados, 'asignadas'))]);

function barra(int $total, int $maximo, string $clase = ''): void
{
    $ancho = round(100 * $total / $maximo, 2);
    ?>
    <div class="barra" aria-hidden="true">
        <span class="<?= escapar($clase) ?>" style="width:<?= $ancho ?>%"></span>
    </div>
    <?php
}

cabecera('Reportes', true);
?>
<h1>Reportes</h1>
<dl class="totales">
    <div><dt>Clientes registrados <i data-lucide="users" aria-hidden="true"></i></dt><dd><?= $totalClientes ?></dd></div>
    <div><dt>Total de solicitudes <i data-lucide="ticket" aria-hidden="true"></i></dt><dd><?= $totalSolicitudes ?></dd></div>
</dl>

<div class="graficas">
    <section class="tarjeta grafica">
        <h2>Solicitudes por estado</h2>
        <ul class="clientes">
            <?php foreach ($estados as $estado => $total): ?>
                <li>
                    <div class="dato"><?= etiquetaSolicitud($estado) ?><strong><?= $total ?></strong></div>
                    <?php barra($total, max(1, $totalSolicitudes), claseEtiquetaSolicitud($estado)); ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="tarjeta grafica">
        <h2>Servicios más solicitados</h2>
        <?php if (!$servicios): ?><p>Todavía no hay servicios registrados.</p><?php endif; ?>
        <ol class="clientes">
            <?php foreach ($servicios as $servicio): ?>
                <li>
                    <div class="dato"><span><?= escapar($servicio['nombre']) ?></span><strong><?= (int) $servicio['total'] ?></strong></div>
                    <?php barra((int) $servicio['total'], $maxServicio); ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
    <section class="tarjeta grafica">
        <h2>Rendimiento por empleado</h2>
        <?php if (!$empleados): ?><p>Todavía no hay empleados registrados.</p><?php endif; ?>
        <ul class="clientes">
            <?php foreach ($empleados as $empleado): ?>
                <li>
                    <strong><?= escapar($empleado['nombre']) ?> · <?= escapar($empleado['especialidad']) ?></strong>
                    <div class="dato"><span>Asignadas</span><strong><?= (int) $empleado['asignadas'] ?></strong></div>
                    <?php barra((int) $empleado['asignadas'], $maxEmpleado, 'barra-asignadas'); ?>
                    <div class="dato"><span>Finalizadas</span><strong><?= (int) $empleado['finalizadas'] ?></strong></div>
                    <?php barra((int) $empleado['finalizadas'], $maxEmpleado, claseEtiquetaSolicitud('Finalizada')); ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php pie(); ?>
