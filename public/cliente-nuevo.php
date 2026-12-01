<?php
require __DIR__ . '/../app/administrador.php';
require __DIR__ . '/../app/ficha.php';

$editar = isset($_GET['id']);
$ficha = $editar ? cargarFicha($conexion) : [];
if ($editar && !$ficha['activo']) {
    http_response_code(409);
    cabecera('Ficha desactivada');
    echo '<h1>Ficha desactivada</h1><p>La edición está cerrada.</p><a href="clientes.php">Volver a clientes</a>';
    pie();
    exit;
}
$conCuenta = isset($ficha['usuario_id']);
$nombre = $ficha['nombre'] ?? '';
$identificacion = $ficha['identificacion'] ?? '';
$telefono = $ficha['telefono'] ?? '';
$correo = $ficha['correo'] ?? '';
$direccion = $ficha['direccion'] ?? '';
$error = '';
$correoCuenta = '';
$errorVinculo = '';

$vinculando = $_SERVER['REQUEST_METHOD'] === 'POST' && campo('accion') === 'vincular';
if ($vinculando) {
    $correoCuenta = trim(campo('correo_cuenta'));
    if (!$editar || $conCuenta) {
        http_response_code(409);
        $error = 'Solo puedes vincular una ficha activa que todavía no tiene cuenta web.';
    } elseif (!correoValido($correoCuenta)) {
        $errorVinculo = 'Escribe el correo con el que el cliente creó su cuenta.';
    } elseif (campo('confirmar_identidad') !== '1') {
        $errorVinculo = 'Confirma que la cuenta pertenece a este cliente.';
    } else {
        require __DIR__ . '/../app/correo.php';
        require __DIR__ . '/../app/limites-acceso.php';
        require __DIR__ . '/../app/vinculacion-cliente.php';
        try {
            $errorVinculo = enviarVinculacion($conexion, (int) $ficha['id'], $correoCuenta);
            if ($errorVinculo === '') {
                $_SESSION['aviso_cliente'] = 'Enlace enviado. La vinculación queda pendiente de confirmación.';
                ir('clientes.php?q=' . rawurlencode($identificacion));
            }
        } catch (PDOException $fallo) {
            http_response_code(503);
            $errorVinculo = 'No se pudo preparar el enlace. Inténtalo más tarde.';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$conCuenta) {
        $nombre = trim(campo('nombre'));
        $correo = trim(campo('correo'));
    }
    $identificacion = strtoupper(trim(campo('identificacion')));
    $telefono = trim(campo('telefono'));
    $direccion = trim(campo('direccion'));
    if (preg_match('/^.{1,100}$/usD', $nombre) !== 1) {
        $error = 'Escribe un nombre de hasta 100 caracteres.';
    } elseif ($correo !== '' && !correoValido($correo)) {
        $error = 'Revisa el correo o deja ese campo vacío.';
    } elseif (preg_match('/^.{0,200}$/usD', $direccion) !== 1) {
        $error = 'La dirección admite hasta 200 caracteres.';
    } else {
        $error = validarContacto($identificacion, $telefono);
    }
    if ($error === '') {
        try {
            $datos = [$nombre, $identificacion, $telefono, $correo === '' ? null : $correo, $direccion === '' ? null : $direccion];
            if ($editar) {
                // <=> también compara fichas sin cuenta (NULL).
                $sql = 'UPDATE clientes SET nombre = ?, identificacion = ?, telefono = ?, correo = ?, direccion = ?
                        WHERE id = ? AND activo = 1 AND usuario_id <=> ?';
                array_push($datos, $ficha['id'], $ficha['usuario_id']);
            } else {
                $sql = 'INSERT INTO clientes (nombre, identificacion, telefono, correo, direccion) VALUES (?, ?, ?, ?, ?)';
            }
            $guardar = $conexion->prepare($sql);
            $guardar->execute($datos);
            if ($editar && $guardar->rowCount() === 0) {
                ir('cliente-nuevo.php?id=' . (int) $ficha['id']);
            }
            $_SESSION['aviso_cliente'] = $editar ? 'Cliente actualizado.' : 'Cliente registrado.';
            ir('clientes.php?q=' . rawurlencode($identificacion));
        } catch (PDOException $fallo) {
            if (($fallo->errorInfo[1] ?? 0) === 1062) {
                $error = 'Ya hay un cliente con esa identificación.';
            } else {
                http_response_code(503);
                $error = 'No se pudo guardar el cliente. Inténtalo de nuevo.';
            }
        }
    }
}
$correoPendiente = false;
if ($editar && !$conCuenta) {
    $pendiente = $conexion->prepare(
        "SELECT u.correo FROM vinculaciones_clientes v JOIN usuarios u ON u.id = v.usuario_id
         WHERE v.cliente_id = ? AND v.vence_en > UTC_TIMESTAMP() AND u.activo = 1 AND u.rol = 'cliente'
           AND NOT EXISTS (SELECT 1 FROM clientes c WHERE c.usuario_id = u.id)"
    );
    $pendiente->execute([$ficha['id']]);
    $correoPendiente = $pendiente->fetchColumn();
}
$titulo = $editar ? 'Editar cliente' : 'Registrar cliente';
cabecera($titulo);
?>
<h1><?= $titulo ?></h1>
<?php if ($conCuenta): ?><p>El nombre y el correo pertenecen a la cuenta web.</p><?php endif; ?>
<?php if ($error): ?><p class="error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<form method="post">
    <?php tokenFormulario(); ?>
    <label>Nombre <input name="nombre" maxlength="100" required <?= $conCuenta ? 'readonly' : '' ?> value="<?= escapar($nombre) ?>"></label>
    <label>Identificación <input name="identificacion" maxlength="25" required value="<?= escapar($identificacion) ?>"></label>
    <label>Teléfono <input type="tel" name="telefono" maxlength="25" required value="<?= escapar($telefono) ?>"></label>
    <label>Correo<?= $conCuenta ? '' : ' (opcional)' ?> <input type="email" name="correo" maxlength="150" <?= $conCuenta ? 'readonly' : '' ?> value="<?= escapar($correo) ?>"></label>
    <label>Dirección (opcional) <input name="direccion" maxlength="200" value="<?= escapar($direccion) ?>"></label>
    <button><?= $editar ? 'Guardar cambios' : 'Guardar cliente' ?></button>
</form>
<?php if ($editar && !$conCuenta): ?>
    <section aria-labelledby="vincular-cuenta">
        <h2 id="vincular-cuenta">Vincular cuenta web</h2>
        <p>Verifica la identidad del cliente antes de enviar el enlace. Sus solicitudes aparecerán en su cuenta cuando confirme desde el correo.</p>
        <?php if ($correoPendiente): ?>
            <p><strong>Pendiente de confirmación</strong> · <?= escapar($correoPendiente) ?></p>
        <?php endif; ?>
        <?php if ($errorVinculo): ?><p class="error" role="alert"><?= escapar($errorVinculo) ?></p><?php endif; ?>
        <form method="post" action="cliente-nuevo.php?id=<?= (int) $ficha['id'] ?>#vincular-cuenta">
            <?php tokenFormulario(); ?>
            <input type="hidden" name="accion" value="vincular">
            <label>Correo de la cuenta web <input name="correo_cuenta" type="email" maxlength="150" required value="<?= escapar($correoCuenta) ?>"></label>
            <label class="filtro-rapido"><input type="checkbox" name="confirmar_identidad" value="1" required> Confirmo que la cuenta pertenece a este cliente</label>
            <button><?= $correoPendiente ? 'Reenviar enlace' : 'Enviar enlace de confirmación' ?></button>
        </form>
    </section>
<?php endif; ?>
<a href="clientes.php">Volver a clientes</a>
<?php pie(); ?>
