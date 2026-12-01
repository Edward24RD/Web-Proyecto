<?php
require __DIR__ . '/../app/comun.php';
require __DIR__ . '/../app/filtros-solicitudes.php';
require __DIR__ . '/../app/Solicitud.php';
$usuarioId = exigirSesion();

$enteroPositivo = ['options' => ['min_range' => 1]];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, $enteroPositivo);
$consulta = $conexion->prepare(
    "SELECT s.estado, s.prioridad, s.descripcion, s.fecha, s.empleado_id, s.cliente_id,
            v.nombre AS servicio, c.nombre AS cliente, responsable.nombre AS responsable, u.rol
     FROM solicitudes s JOIN servicios v ON v.id = s.servicio_id
     JOIN clientes c ON c.id = s.cliente_id
     LEFT JOIN empleados e ON e.id = s.empleado_id
     LEFT JOIN usuarios responsable ON responsable.id = e.usuario_id
     JOIN usuarios u ON u.id = ? AND u.activo = 1
     WHERE s.id = ? AND (u.rol = 'administrador'
       OR (u.rol = 'cliente' AND c.usuario_id = u.id)
       OR (u.rol = 'empleado' AND e.usuario_id = u.id))"
);
$consulta->execute([$usuarioId, $id ?: 0]);
$solicitud = $consulta->fetch(PDO::FETCH_ASSOC);
if (!$solicitud) {
    http_response_code(404);
    exit('Solicitud no encontrada.');
}

$esAdmin = $solicitud['rol'] === 'administrador';
$esEmpleado = $solicitud['rol'] === 'empleado';
$origen = $esAdmin ? filter_input(INPUT_GET, 'origen', FILTER_VALIDATE_INT, $enteroPositivo) : null;
$clienteOrigen = $esAdmin && !$origen ? filter_input(INPUT_GET, 'cliente', FILTER_VALIDATE_INT, $enteroPositivo) : null;
$desdeCliente = $clienteOrigen === (int) $solicitud['cliente_id'];
$rutaLista = $esEmpleado || $origen ? 'empleado-solicitudes.php' : 'solicitudes.php';
$filtros = leerFiltrosSolicitudes($esAdmin && !$origen);
$pagina = paginaPedida();
$contextoLista = ['cliente' => $desdeCliente ? $clienteOrigen : '', 'pagina' => $pagina > 1 ? $pagina : ''] + $filtros;
$volver = urlListado($rutaLista, ($origen ? ['id' => $origen] : []) + $contextoLista);
$detalle = urlListado('solicitud-historial.php', ['id' => $id, 'origen' => $origen ?: ''] + $contextoLista);
$puedeReabrir = $esAdmin && $solicitud['estado'] === 'Finalizada';
$puedeAsignar = $esAdmin && $solicitud['empleado_id'] === null && $solicitud['estado'] === 'Pendiente';
$puedeReasignar = $esAdmin && $solicitud['empleado_id'] !== null
    && $solicitud['estado'] !== 'Finalizada';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pedido = new Solicitud($conexion, $id);
    $accion = campo('accion');
    $aviso = '';
    try {
        if ($esEmpleado && $accion === 'estado') {
            $estadoNuevo = campo('estado');
            $notaCierre = $estadoNuevo === 'Finalizada' ? trim(campo('nota_cierre')) : '';
            if (!in_array($estadoNuevo, ESTADOS_SOLICITUD, true) || preg_match('/^.{0,1000}$/usD', $notaCierre) !== 1) {
                http_response_code(400);
                $error = 'Selecciona un estado válido. La nota de cierre admite hasta 1000 caracteres.';
            } else {
                $cambio = $pedido->cambiarEstado((int) $solicitud['empleado_id'], $usuarioId, $estadoNuevo, $notaCierre === '' ? null : $notaCierre);
                if ($cambio === null) {
                    http_response_code(404);
                    exit('Solicitud no encontrada.');
                }
                $aviso = $cambio ? 'Estado actualizado.' : 'La solicitud ya tiene ese estado.';
            }
        } elseif ($esAdmin && $accion === 'reabrir') {
            if ($pedido->reabrir($usuarioId)) {
                $aviso = 'Solicitud reabierta.';
            } else {
                http_response_code(409);
                $error = 'Solo se puede reabrir una solicitud finalizada.';
            }
        } elseif ($esAdmin && in_array($accion, ['asignar', 'reasignar'], true)) {
            $empleadoNuevo = filter_var(campo('empleado_id'), FILTER_VALIDATE_INT, $enteroPositivo);
            $responsableEsperado = $accion === 'reasignar'
                ? filter_var(campo('responsable_actual'), FILTER_VALIDATE_INT, $enteroPositivo) : null;
            $puedeCambiar = $accion === 'asignar' ? $puedeAsignar : $puedeReasignar && $responsableEsperado;
            if ($empleadoNuevo && $puedeCambiar && $pedido->asignar($empleadoNuevo, $usuarioId, $responsableEsperado)) {
                $aviso = $accion === 'asignar' ? 'Solicitud asignada.' : 'Responsable actualizado.';
            } else {
                http_response_code(409);
                $error = 'Revisa el responsable actual y selecciona un empleado disponible.';
            }
        } else {
            http_response_code(403);
            exit('No tienes permiso para realizar este cambio.');
        }
    } catch (DomainException $fallo) {
        http_response_code(409);
        $error = $fallo->getMessage();
    } catch (PDOException $fallo) {
        http_response_code(503);
        $error = 'No se pudo guardar el cambio. Inténtalo de nuevo.';
    }
    if ($aviso !== '') {
        $_SESSION['aviso_detalle'] = $aviso;
        ir($detalle);
    }
}
$alternativas = [];
if ($puedeAsignar || $puedeReasignar) {
    $alternativas = array_filter(Solicitud::empleadosDisponibles($conexion),
        fn($empleado) => (int) $empleado['id'] !== (int) $solicitud['empleado_id']);
}

$consulta = $conexion->prepare(
    'SELECT h.estado_anterior, h.estado_nuevo, h.fecha, h.nota_cierre, u.nombre,
            anterior.nombre AS responsable_anterior, nuevo.nombre AS responsable_nuevo
     FROM historial h JOIN usuarios u ON u.id = h.usuario_id
     LEFT JOIN empleados ea ON ea.id = h.empleado_anterior_id
     LEFT JOIN usuarios anterior ON anterior.id = ea.usuario_id
     LEFT JOIN empleados en ON en.id = h.empleado_nuevo_id
     LEFT JOIN usuarios nuevo ON nuevo.id = en.usuario_id
     WHERE h.solicitud_id = ? ORDER BY h.fecha, h.id'
);
$consulta->execute([$id]);
$historial = $consulta->fetchAll(PDO::FETCH_ASSOC);
$fechaSolicitud = new DateTimeImmutable($solicitud['fecha']);
$fechaFinalizacion = null;
if ($solicitud['estado'] === 'Finalizada') {
    foreach ($historial as $cambio) {
        if ($cambio['estado_nuevo'] === 'Finalizada') {
            $fechaFinalizacion = new DateTimeImmutable($cambio['fecha']);
        }
    }
}
cabecera('Detalle de la solicitud', false, $desdeCliente ? 'clientes.php' : null);
?>
<h1>Solicitud #<?= (int) $id ?></h1>
<p><a href="<?= escapar($volver) ?>">Volver a solicitudes</a></p>
<div class="tarjeta ficha-solicitud">
    <dl class="detalle-solicitud resumen-solicitud">
        <div><dt>Estado</dt><dd><?= etiquetaSolicitud($solicitud['estado']) ?></dd></div>
        <div><dt>Prioridad</dt><dd><?= etiquetaSolicitud($solicitud['prioridad']) ?></dd></div>
        <div>
            <dt>Fecha de solicitud</dt>
            <dd><time datetime="<?= $fechaSolicitud->format('Y-m-d\TH:i:s') ?>"><?= $fechaSolicitud->format('d/m/Y H:i') ?></time></dd>
        </div>
        <div>
            <dt>Fecha de finalización</dt>
            <dd>
                <?php if ($fechaFinalizacion): ?>
                    <time datetime="<?= $fechaFinalizacion->format('Y-m-d\TH:i:s') ?>"><?= $fechaFinalizacion->format('d/m/Y H:i') ?></time>
                <?php else: ?>
                    <?= $solicitud['estado'] === 'Finalizada' ? 'Se cerró sin guardar la fecha' : 'Pendiente de finalizar' ?>
                <?php endif; ?>
            </dd>
        </div>
    </dl>
    <dl class="detalle-solicitud datos-solicitud">
        <div><dt>Cliente</dt><dd><?= escapar($solicitud['cliente']) ?></dd></div>
        <div><dt>Servicio</dt><dd><?= escapar($solicitud['servicio']) ?></dd></div>
        <div><dt>Responsable</dt><dd><?= escapar($solicitud['responsable'] ?? 'Por asignar') ?></dd></div>
        <div class="descripcion-campo"><dt>Descripción</dt><dd class="descripcion-solicitud"><?= escapar($solicitud['descripcion']) ?></dd></div>
    </dl>
</div>
<?php mostrarAviso('aviso_detalle'); ?>
<?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<?php if ($puedeReabrir): ?>
    <form method="post">
        <?php tokenFormulario(); ?>
        <input type="hidden" name="accion" value="reabrir">
        <button>Reabrir solicitud</button>
    </form>
<?php endif; ?>
<?php if ($puedeAsignar || $puedeReasignar): ?>
    <?php if ($alternativas): ?>
        <form method="post">
            <?php tokenFormulario(); ?>
            <input type="hidden" name="accion" value="<?= $puedeAsignar ? 'asignar' : 'reasignar' ?>">
            <input type="hidden" name="responsable_actual" value="<?= (int) $solicitud['empleado_id'] ?>">
            <label><?= $puedeAsignar ? 'Asignar responsable' : 'Nuevo responsable' ?>
                <select name="empleado_id" required>
                    <option value="">Selecciona un empleado</option>
                    <?php foreach ($alternativas as $empleado): ?>
                        <option value="<?= (int) $empleado['id'] ?>"><?= escapar($empleado['nombre']) ?> · <?= escapar($empleado['especialidad']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button><?= $puedeAsignar ? 'Asignar' : 'Reasignar' ?></button>
        </form>
    <?php else: ?>
        <p><?= $puedeAsignar ? 'No hay empleados disponibles.' : 'No hay otro empleado disponible para reasignar esta solicitud.' ?></p>
    <?php endif; ?>
<?php endif; ?>
<?php if ($esEmpleado && $solicitud['estado'] !== 'Finalizada'): ?>
    <form method="post" data-estado-actual="<?= escapar($solicitud['estado']) ?>">
        <?php tokenFormulario(); ?>
        <input type="hidden" name="accion" value="estado">
        <label>Nuevo estado
            <select name="estado">
                <?php foreach (ESTADOS_SOLICITUD as $estado): ?>
                    <option <?= $estado === $solicitud['estado'] ? 'selected' : '' ?>><?= $estado ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="nota-cierre" hidden>Nota de cierre (opcional)
            <textarea name="nota_cierre" rows="3" maxlength="1000" disabled></textarea>
        </label>
        <button>Guardar estado</button>
    </form>
    <script src="js/nota-cierre.js" defer></script>
<?php elseif ($esEmpleado): ?>
    <p>Solo el administrador puede reabrir este trabajo.</p>
<?php endif; ?>
<h2 id="historial">Historial</h2>
<?php if ($historial): ?>
    <ol class="clientes">
        <?php foreach ($historial as $cambio): ?>
            <li>
                <?php if ($cambio['estado_nuevo'] !== null): ?>
                    <div><strong><?= $cambio['estado_anterior'] === null ? 'Estado inicial' : 'Cambió a' ?></strong> <?= etiquetaSolicitud($cambio['estado_nuevo']) ?></div>
                    <?php if ($cambio['estado_anterior'] !== null): ?>
                        <div class="historial-secundario">Estado anterior: <?= escapar($cambio['estado_anterior']) ?></div>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($cambio['responsable_anterior'] !== null || $cambio['responsable_nuevo'] !== null): ?>
                    <div><strong><?= $cambio['responsable_nuevo'] === null ? 'Se retiró el responsable' : 'Responsable asignado: ' . escapar($cambio['responsable_nuevo']) ?></strong></div>
                    <?php if ($cambio['responsable_anterior'] !== null): ?>
                        <div class="historial-secundario">Responsable anterior: <?= escapar($cambio['responsable_anterior']) ?></div>
                    <?php endif; ?>
                <?php endif; ?>
                <?php $fechaCambio = new DateTimeImmutable($cambio['fecha']); ?>
                <div class="historial-secundario"><?= escapar($cambio['nombre']) ?> · <time datetime="<?= $fechaCambio->format('Y-m-d\TH:i:s') ?>"><?= $fechaCambio->format('d/m/Y H:i') ?></time></div>
                <?php if ($cambio['nota_cierre'] !== null): ?>
                    <div class="descripcion-solicitud"><strong>Nota de cierre</strong> · <?= escapar($cambio['nota_cierre']) ?></div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
<?php else: ?>
    <p>Todavía no hay cambios registrados.</p>
<?php endif; ?>
<?php pie(); ?>
