<?php
require __DIR__ . '/../app/comun.php';
require __DIR__ . '/../app/ficha.php';
require __DIR__ . '/../app/filtros-solicitudes.php';

$usuarioId = exigirSesion();
$consulta = $conexion->prepare(
    'SELECT u.nombre, u.correo, u.rol, c.id AS ficha_id, c.identificacion, c.telefono, c.activo
     FROM usuarios u LEFT JOIN clientes c ON c.usuario_id = u.id
     WHERE u.id = ? AND u.activo = 1'
);
$consulta->execute([$usuarioId]);
$cuenta = $consulta->fetch(PDO::FETCH_ASSOC);
if (!$cuenta) {
    session_destroy();
    ir('entrar.php');
}

$rol = $cuenta['rol'];
$mostrarFicha = $rol === 'cliente' && (($_GET['vista'] ?? '') === 'ficha' || $_SERVER['REQUEST_METHOD'] === 'POST');
$puedeEditar = $rol === 'cliente' && ($cuenta['ficha_id'] === null || $cuenta['activo']);
$identificacion = $cuenta['identificacion'] ?? '';
$telefono = $cuenta['telefono'] ?? '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$puedeEditar) {
        http_response_code(403);
        exit('Esta cuenta no puede editar la ficha.');
    }
    $identificacion = strtoupper(trim(campo('identificacion')));
    $telefono = trim(campo('telefono'));
    $error = validarContacto($identificacion, $telefono);
    if ($error === '') {
        try {
            if ($cuenta['ficha_id'] === null) {
                $guardar = $conexion->prepare('INSERT INTO clientes (usuario_id, nombre, correo, identificacion, telefono) VALUES (?, ?, ?, ?, ?)');
                $guardar->execute([$usuarioId, $cuenta['nombre'], $cuenta['correo'], $identificacion, $telefono]);
            } else {
                $guardar = $conexion->prepare('UPDATE clientes SET identificacion = ?, telefono = ? WHERE usuario_id = ? AND activo = 1');
                $guardar->execute([$identificacion, $telefono, $usuarioId]);
                if ($guardar->rowCount() === 0) {
                    ir('cuenta.php?vista=ficha');
                }
            }
            $_SESSION['ficha_guardada'] = true;
            ir('cuenta.php?vista=ficha');
        } catch (PDOException $fallo) {
            $error = ($fallo->errorInfo[1] ?? 0) === 1062
                ? 'Ya existe una ficha con esa identificación. Si es tuya, pide a soporte que la vincule con tu cuenta web.'
                : 'No se pudo guardar la ficha. Inténtalo de nuevo.';
        }
    }
}

if (!$mostrarFicha) {
    $sqlResumen = match ($rol) {
        'administrador' => "SELECT COUNT(*) FROM solicitudes WHERE estado = 'Pendiente' AND empleado_id IS NULL",
        'empleado' => "SELECT COUNT(*) FROM solicitudes s JOIN empleados e ON e.id = s.empleado_id
                       WHERE e.usuario_id = ? AND s.estado <> 'Finalizada'",
        'cliente' => "SELECT COUNT(*) FROM solicitudes WHERE cliente_id = ? AND estado <> 'Finalizada'",
    };
    $parametros = match ($rol) {
        'administrador' => [],
        'empleado' => [$usuarioId],
        'cliente' => [$cuenta['ficha_id']],
    };
    $consulta = $conexion->prepare($sqlResumen);
    $consulta->execute($parametros);
    $total = (int) $consulta->fetchColumn();
    $sinPendientes = $rol === 'administrador' && $total === 0;
    $etiqueta = match ($rol) {
        'administrador' => 'Solicitudes pendientes de asignar',
        'empleado' => 'Trabajos asignados abiertos',
        'cliente' => 'Mis solicitudes abiertas',
    };
    $reciente = false;
    if ($rol === 'cliente' && $cuenta['ficha_id'] !== null) {
        $consulta = $conexion->prepare(
            'SELECT s.id, s.estado, v.nombre AS servicio FROM solicitudes s JOIN servicios v ON v.id = s.servicio_id
             WHERE s.cliente_id = ? ORDER BY s.fecha DESC, s.id DESC LIMIT 1'
        );
        $consulta->execute([$cuenta['ficha_id']]);
        $reciente = $consulta->fetch(PDO::FETCH_ASSOC);
    }
}
cabecera($mostrarFicha ? 'Mi ficha' : 'Inicio', !$mostrarFicha);
?>
<?php if ($mostrarFicha): ?>
<h1>Mi ficha</h1>
<?php else: ?>
<h1>Hola, <?= escapar($cuenta['nombre']) ?></h1>
<dl class="resumen-panel">
    <dt><?= escapar($etiqueta) ?> <i data-lucide="ticket" aria-hidden="true"></i></dt>
    <?php if ($sinPendientes): ?>
        <dd class="resumen-vacio">No hay solicitudes por asignar</dd>
    <?php else: ?>
        <dd><?= $total ?></dd>
    <?php endif; ?>
</dl>
<?php if ($rol === 'administrador'): ?>
    <div class="acciones panel-acciones">
        <a class="boton" href="solicitudes.php?vista=nueva">Nueva solicitud</a>
        <?php if (!$sinPendientes): ?>
            <a class="boton boton-secundario" href="solicitudes.php?por_asignar=1">Ver pendientes de asignar</a>
        <?php endif; ?>
    </div>
<?php elseif ($rol === 'empleado'): ?>
    <p><a class="boton" href="empleado-solicitudes.php">Mis solicitudes</a></p>
<?php else: ?>
    <div class="acciones panel-acciones">
        <?php if ($cuenta['activo']): ?>
            <a class="boton" href="solicitudes.php?vista=nueva">Nueva solicitud</a>
        <?php elseif ($cuenta['ficha_id'] === null): ?>
            <a class="boton" href="cuenta.php?vista=ficha">Completar mi ficha</a>
        <?php else: ?>
            <p>Tu ficha está desactivada.</p>
        <?php endif; ?>
    </div>
    <?php if ($reciente): ?>
        <section class="pedido-reciente">
            <h2>Mi última solicitud</h2>
            <p>
                <a href="solicitud-historial.php?id=<?= (int) $reciente['id'] ?>">#<?= (int) $reciente['id'] ?> · <?= escapar($reciente['servicio']) ?></a>
                <?= etiquetaSolicitud($reciente['estado']) ?>
            </p>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php endif; ?>
<?php if ($mostrarFicha && $puedeEditar): ?>
    <p>Correo de la cuenta: <?= escapar($cuenta['correo']) ?></p>
    <?php if (!empty($_SESSION['ficha_guardada'])): ?>
        <p class="exito" role="status">Ficha guardada.</p>
        <?php unset($_SESSION['ficha_guardada']); ?>
    <?php endif; ?>
    <?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
    <form method="post" action="cuenta.php?vista=ficha">
        <?php tokenFormulario(); ?>
        <label>Identificación <input name="identificacion" maxlength="25" required value="<?= escapar($identificacion) ?>"></label>
        <label>Teléfono <input type="tel" name="telefono" autocomplete="tel" maxlength="25" required value="<?= escapar($telefono) ?>"></label>
        <button>Guardar ficha</button>
    </form>
<?php elseif ($mostrarFicha): ?>
    <p>Tu ficha está desactivada.</p>
<?php endif; ?>
<?php pie(); ?>
