<?php
function enviarVinculacion(PDO $conexion, int $fichaId, string $correo): string
{
    $consulta = $conexion->prepare(
        "SELECT u.id, u.correo, c.id AS ficha_id
         FROM usuarios u LEFT JOIN clientes c ON c.usuario_id = u.id
         WHERE u.correo = ? AND u.rol = 'cliente' AND u.activo = 1"
    );
    $consulta->execute([$correo]);
    $cuenta = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$cuenta) {
        return 'No se encontró una cuenta de cliente activa con ese correo.';
    }
    if ($cuenta['ficha_id'] !== null) {
        return 'Esa cuenta ya está vinculada a una ficha.';
    }
    if (!permitirIntento($conexion, 'vincular', $cuenta['correo'])) {
        return 'Se alcanzó el límite de envíos. Espera unos minutos antes de reenviar el enlace.';
    }

    $codigo = bin2hex(random_bytes(32));
    $hash = hash('sha256', $codigo);
    $guardar = $conexion->prepare(
        'INSERT INTO vinculaciones_clientes (cliente_id, usuario_id, codigo_hash, vence_en)
         SELECT id, ?, ?, UTC_TIMESTAMP() + INTERVAL 30 MINUTE
         FROM clientes WHERE id = ? AND activo = 1 AND usuario_id IS NULL
         ON DUPLICATE KEY UPDATE usuario_id = ?, codigo_hash = ?, vence_en = UTC_TIMESTAMP() + INTERVAL 30 MINUTE'
    );
    $guardar->execute([$cuenta['id'], $hash, $fichaId, $cuenta['id'], $hash]);
    if (!$guardar->rowCount()) {
        return 'La ficha ya no está disponible para vincularse. Vuelve a abrirla.';
    }
    $enlace = urlAplicacion() . '/confirmar-vinculacion.php?codigo=' . $codigo;
    $mensaje = "Abre este enlace y pulsa Confirmar vinculación para ver tus solicitudes anteriores. El enlace vence en 30 minutos.\r\n\r\n$enlace\r\n";
    if (!enviarCorreo($cuenta['correo'], 'Confirmar vinculacion de cliente', $mensaje)) {
        retirarVinculacion($conexion, $hash);
        return 'No se pudo enviar el correo de vinculación. Inténtalo más tarde.';
    }
    return '';
}

function retirarVinculacion(PDO $conexion, string $hash): void
{
    $retirar = $conexion->prepare('DELETE FROM vinculaciones_clientes WHERE codigo_hash = ?');
    $retirar->execute([$hash]);
}

function vinculacionVigente(PDO $conexion, string $hash): bool
{
    $consulta = $conexion->prepare(
        "SELECT v.cliente_id FROM vinculaciones_clientes v
         JOIN clientes c ON c.id = v.cliente_id JOIN usuarios u ON u.id = v.usuario_id
         WHERE v.codigo_hash = ? AND v.vence_en > UTC_TIMESTAMP()
           AND c.activo = 1 AND c.usuario_id IS NULL AND u.rol = 'cliente' AND u.activo = 1
           AND NOT EXISTS (SELECT 1 FROM clientes otra WHERE otra.usuario_id = u.id)"
    );
    $consulta->execute([$hash]);
    return $consulta->fetchColumn() !== false;
}

function confirmarVinculacion(PDO $conexion, string $hash): bool
{
    $conexion->beginTransaction();
    try {
        $vincular = $conexion->prepare(
            "UPDATE vinculaciones_clientes v
             JOIN clientes c ON c.id = v.cliente_id JOIN usuarios u ON u.id = v.usuario_id
             SET c.usuario_id = u.id, c.nombre = u.nombre, c.correo = u.correo
             WHERE v.codigo_hash = ? AND v.vence_en > UTC_TIMESTAMP()
               AND c.activo = 1 AND c.usuario_id IS NULL AND u.rol = 'cliente' AND u.activo = 1"
        );
        $vincular->execute([$hash]);
        if ($vincular->rowCount() !== 1) {
            $conexion->rollBack();
            return false;
        }
        retirarVinculacion($conexion, $hash);
        $conexion->commit();
        return true;
    } catch (Throwable $fallo) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        throw $fallo;
    }
}
