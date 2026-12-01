<?php
function permitirIntento(PDO $conexion, string $accion, string $correo): bool
{
    // Una ventana de 15 minutos. La IP viene del servidor, no de una cabecera del usuario.
    $ahora = time();
    $vence = (intdiv($ahora, 900) + 1) * 900;
    $limites = $accion === 'ingreso' ? [30, 5] : [15, 3];
    $claves = [
        hash('sha256', 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? '')),
        hash('sha256', 'correo:' . strtolower($correo)),
    ];
    $limpiar = $conexion->prepare('DELETE FROM intentos_acceso WHERE vence_en <= ? LIMIT 100');
    $limpiar->execute([$ahora]);
    $guardar = $conexion->prepare(
        'INSERT INTO intentos_acceso (accion, clave, vence_en, intentos) VALUES (?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE intentos = LEAST(intentos + 1, ?)'
    );
    $leer = $conexion->prepare('SELECT intentos FROM intentos_acceso WHERE accion = ? AND clave = ? AND vence_en = ?');
    $conexion->beginTransaction();
    try {
        foreach ($claves as $indice => $clave) {
            $limite = $limites[$indice];
            $guardar->execute([$accion, $clave, $vence, $limite + 1]);
            $leer->execute([$accion, $clave, $vence]);
            if ((int) $leer->fetchColumn() > $limite) {
                $conexion->commit();
                return false;
            }
        }
        $conexion->commit();
        return true;
    } catch (Throwable $fallo) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        throw $fallo;
    }
}

function limpiarIntentosIngreso(PDO $conexion, string $correo): void
{
    $consulta = $conexion->prepare("DELETE FROM intentos_acceso WHERE accion = 'ingreso' AND clave = ?");
    $consulta->execute([hash('sha256', 'correo:' . strtolower($correo))]);
}
