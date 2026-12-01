<?php
require __DIR__ . '/../app/comun.php';
require __DIR__ . '/../app/filtros-solicitudes.php';
$usuarioId = exigirSesion();
if (!in_array($rolSesion, ['administrador', 'cliente'], true)) {
    http_response_code(403);
    exit('Esta página es para clientes y administradores.');
}
$esAdmin = $rolSesion === 'administrador';
$ficha = null;
if (!$esAdmin) {
    $consulta = $conexion->prepare('SELECT id, activo FROM clientes WHERE usuario_id = ?');
    $consulta->execute([$usuarioId]);
    $ficha = $consulta->fetch(PDO::FETCH_ASSOC) ?: null;
}
$puedeCrear = $esAdmin || !empty($ficha['activo']);
$creando = $_SERVER['REQUEST_METHOD'] === 'POST' && (!$esAdmin || campo('accion') === 'crear');
$mostrarNueva = ($_GET['vista'] ?? '') === 'nueva' || $creando;
$prioridad = 'Media';
$descripcion = '';
$servicioId = null;
$clienteId = null;
$error = '';
$enteroPositivo = ['options' => ['min_range' => 1]];

$clienteHistorial = null;
if (!$mostrarNueva && isset($_GET['cliente'])) {
    if (!$esAdmin) {
        http_response_code(403);
        exit('Solo el administrador puede consultar el historial de otra ficha.');
    }
    $idHistorial = filter_input(INPUT_GET, 'cliente', FILTER_VALIDATE_INT, $enteroPositivo);
    $consulta = $conexion->prepare('SELECT id, nombre FROM clientes WHERE id = ?');
    $consulta->execute([$idHistorial ?: 0]);
    $clienteHistorial = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$clienteHistorial) {
        http_response_code(404);
        exit('Cliente no encontrado.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$creando) {
        http_response_code(400);
        $error = 'Abre la ficha de la solicitud para asignar un responsable.';
    } else {
        $servicioId = filter_var(campo('servicio_id'), FILTER_VALIDATE_INT, $enteroPositivo);
        $prioridad = campo('prioridad');
        $descripcion = trim(campo('descripcion'));
        $clienteId = $esAdmin ? filter_var(campo('cliente_id'), FILTER_VALIDATE_INT, $enteroPositivo) : ($ficha['id'] ?? null);
        if (!$puedeCrear) {
            http_response_code(403);
            $error = 'Necesitas una ficha activa para crear una solicitud.';
        } elseif (!$clienteId) {
            $error = 'Selecciona un cliente activo.';
        } elseif (!$servicioId || !in_array($prioridad, PRIORIDADES_SOLICITUD, true) || preg_match('/^.{1,1000}$/usD', $descripcion) !== 1) {
            $error = 'Elige un servicio y una prioridad, y escribe una descripción de hasta 1000 caracteres.';
        } else {
            // El cliente usa su propia ficha. Solo el administrador puede elegir otra.
            $filtroFicha = $esAdmin ? 'c.id = ?' : 'c.usuario_id = ?';
            $crear = $conexion->prepare(
                'INSERT INTO solicitudes (cliente_id, servicio_id, prioridad, descripcion)
                 SELECT c.id, v.id, ?, ? FROM clientes c JOIN servicios v ON v.id = ?
                 WHERE ' . $filtroFicha . ' AND c.activo = 1'
            );
            $crear->execute([$prioridad, $descripcion, $servicioId, $esAdmin ? $clienteId : $usuarioId]);
            if ($crear->rowCount()) {
                $_SESSION['aviso_solicitud'] = 'Solicitud creada.';
                ir('solicitudes.php');
            }
            $error = 'Comprueba que el servicio exista y que la ficha del cliente esté activa.';
        }
    }
}

$titulo = $clienteHistorial ? 'Solicitudes de ' . $clienteHistorial['nombre'] : ($esAdmin ? 'Solicitudes' : 'Mis solicitudes');
$volver = $esAdmin ? 'Volver a solicitudes' : 'Volver a mis solicitudes';
if ($mostrarNueva) {
    $clientesActivos = $esAdmin
        ? $conexion->query('SELECT id, nombre, identificacion FROM clientes WHERE activo = 1 ORDER BY nombre, id')
            ->fetchAll(PDO::FETCH_ASSOC)
        : [];
    $servicios = $puedeCrear
        ? $conexion->query('SELECT id, nombre FROM servicios ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC)
        : [];
} else {
    $filtros = leerFiltrosSolicitudes($esAdmin);
    $permiso = $esAdmin ? '1 = 1' : 'c.usuario_id = ?';
    $parametros = $esAdmin ? [] : [$usuarioId];
    if ($clienteHistorial) {
        $permiso = 's.cliente_id = ?';
        $parametros = [(int) $clienteHistorial['id']];
    }
    $listado = listadoSolicitudes($conexion, $filtros, $permiso, $parametros);
    $rutaLista = 'solicitudes.php';
    $contexto = $clienteHistorial ? ['cliente' => (int) $clienteHistorial['id']] : [];
    $mostrarCliente = $esAdmin && !$clienteHistorial;
    $mostrarResponsable = $esAdmin;
    $mensajeVacio = $clienteHistorial ? 'Este cliente todavía no tiene solicitudes.' : 'Todavía no hay solicitudes.';
}
cabecera($mostrarNueva ? 'Nueva solicitud' : $titulo, !$mostrarNueva, $clienteHistorial ? 'clientes.php' : null);
?>
<div class="encabezado-pagina">
    <h1><?= $mostrarNueva ? 'Nueva solicitud' : escapar($titulo) ?></h1>
    <?php if (!$mostrarNueva && !$clienteHistorial && $puedeCrear): ?>
        <a class="boton" href="solicitudes.php?vista=nueva"><i data-lucide="plus" aria-hidden="true"></i> Nueva solicitud</a>
    <?php endif; ?>
</div>
<?php if ($clienteHistorial): ?><p><a class="boton" href="clientes.php">Volver a clientes</a></p><?php endif; ?>
<?php mostrarAviso('aviso_solicitud'); ?>
<?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<?php if ($mostrarNueva): ?>
    <p><a href="solicitudes.php"><?= $volver ?></a></p>
<?php if ($esAdmin && !$clientesActivos): ?>
    <p>Necesitas un cliente activo para crear una solicitud. <a href="cliente-nuevo.php">Registrar cliente</a></p>
<?php elseif ($servicios): ?>
    <form method="post" action="solicitudes.php?vista=nueva">
        <?php tokenFormulario(); ?>
        <input type="hidden" name="accion" value="crear">
        <?php if ($esAdmin): ?>
            <label>Cliente
                <select name="cliente_id" required>
                    <option value="">Selecciona un cliente</option>
                    <?php foreach ($clientesActivos as $cliente): ?>
                        <option value="<?= (int) $cliente['id'] ?>" <?= $clienteId === (int) $cliente['id'] ? 'selected' : '' ?>>
                            <?= escapar($cliente['nombre']) ?> · <?= escapar($cliente['identificacion']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <label>Servicio
            <select name="servicio_id" required>
                <option value="">Selecciona un servicio</option>
                <?php foreach ($servicios as $servicio): ?>
                    <option value="<?= (int) $servicio['id'] ?>" <?= $servicioId === (int) $servicio['id'] ? 'selected' : '' ?>><?= escapar($servicio['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Prioridad
            <select name="prioridad">
                <?php foreach (PRIORIDADES_SOLICITUD as $opcion): ?>
                    <option <?= $prioridad === $opcion ? 'selected' : '' ?>><?= $opcion ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Descripción <textarea name="descripcion" rows="3" maxlength="1000" required><?= escapar($descripcion) ?></textarea></label>
        <button>Crear solicitud</button>
    </form>
<?php elseif (!$puedeCrear): ?>
    <p>Necesitas una ficha activa para crear solicitudes. <a href="cuenta.php?vista=ficha">Ir a Mi ficha</a></p>
<?php else: ?>
    <p>El catálogo de servicios está vacío.</p>
<?php endif; ?>
<?php else: ?>
<?php if (!$esAdmin && !$ficha): ?>
    <p><a href="cuenta.php?vista=ficha">Completa tu ficha</a> para poder crear solicitudes.</p>
<?php endif; ?>
<?php require __DIR__ . '/../app/listado-solicitudes.php'; ?>
<?php endif; ?>
<?php pie(); ?>
