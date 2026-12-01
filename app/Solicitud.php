<?php
final class Solicitud
{
    public function __construct(private PDO $conexion, private int $id)
    {
    }

    public static function empleadosDisponibles(PDO $conexion): array
    {
        return $conexion->query(
            "SELECT e.id, u.nombre, e.especialidad FROM empleados e JOIN usuarios u ON u.id = e.usuario_id
             WHERE e.disponible = 1 AND u.activo = 1 AND u.rol = 'empleado' ORDER BY u.nombre, e.id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function asignar(int $empleadoId, int $usuarioId, ?int $responsableEsperado = null): bool
    {
        $this->conexion->beginTransaction();
        try {
            $disponible = $this->conexion->prepare(
                "SELECT e.id FROM empleados e JOIN usuarios u ON u.id = e.usuario_id
                 WHERE e.id = ? AND e.disponible = 1 AND u.activo = 1 AND u.rol = 'empleado' FOR UPDATE"
            );
            $disponible->execute([$empleadoId]);
            if ($disponible->fetchColumn() === false) {
                $this->conexion->rollBack();
                return false;
            }

            $consulta = $this->conexion->prepare('SELECT estado, empleado_id FROM solicitudes WHERE id = ? FOR UPDATE');
            $consulta->execute([$this->id]);
            $solicitud = $consulta->fetch(PDO::FETCH_ASSOC);
            $responsable = isset($solicitud['empleado_id']) ? (int) $solicitud['empleado_id'] : null;
            // Si otra persona ya cambió el responsable, se debe revisar la ficha antes de volver a asignar.
            if (!$solicitud || $responsable !== $responsableEsperado || $responsable === $empleadoId
                || $solicitud['estado'] === 'Finalizada' || ($responsable === null && $solicitud['estado'] !== 'Pendiente')) {
                $this->conexion->rollBack();
                return false;
            }

            $asignar = $this->conexion->prepare('UPDATE solicitudes SET empleado_id = ? WHERE id = ?');
            $asignar->execute([$empleadoId, $this->id]);
            if ($asignar->rowCount() !== 1) {
                $this->conexion->rollBack();
                return false;
            }
            $historial = $this->conexion->prepare(
                'INSERT INTO historial (solicitud_id, usuario_id, empleado_anterior_id, empleado_nuevo_id) VALUES (?, ?, ?, ?)'
            );
            $historial->execute([$this->id, $usuarioId, $responsable, $empleadoId]);
            $this->conexion->commit();
            return true;
        } catch (Throwable $fallo) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $fallo;
        }
    }

    // Devuelve null si no está asignada al empleado y false si ya tenía ese estado.
    public function cambiarEstado(int $empleadoId, int $usuarioId, string $estadoNuevo, ?string $notaCierre = null): ?bool
    {
        return $this->guardarEstado($empleadoId, $usuarioId, $estadoNuevo, $notaCierre);
    }

    public function reabrir(int $administradorId): bool
    {
        return $this->guardarEstado(null, $administradorId, 'En proceso', null) === true;
    }

    private function guardarEstado(?int $empleadoId, int $usuarioId, string $estadoNuevo, ?string $notaCierre): ?bool
    {
        $this->conexion->beginTransaction();
        try {
            // Bloquea la fila hasta guardar el estado y su historial juntos.
            $permiso = $empleadoId === null
                ? "EXISTS (SELECT 1 FROM usuarios WHERE id = ? AND rol = 'administrador' AND activo = 1)"
                : 'empleado_id = ?';
            $consulta = $this->conexion->prepare(
                'SELECT estado, empleado_id FROM solicitudes WHERE id = ? AND ' . $permiso . ' FOR UPDATE'
            );
            $consulta->execute([$this->id, $empleadoId ?? $usuarioId]);
            $solicitud = $consulta->fetch(PDO::FETCH_ASSOC);
            if (!$solicitud) {
                $this->conexion->rollBack();
                return null;
            }

            $estadoAnterior = $solicitud['estado'];
            $responsableRetirado = null;
            if ($empleadoId === null) {
                if ($estadoAnterior !== 'Finalizada') {
                    $this->conexion->rollBack();
                    return false;
                }
                $estadoNuevo = $solicitud['empleado_id'] === null ? 'Pendiente' : 'En proceso';
                if ($solicitud['empleado_id'] !== null) {
                    $responsable = $this->conexion->prepare(
                        "SELECT u.activo FROM empleados e JOIN usuarios u ON u.id = e.usuario_id
                         WHERE e.id = ? AND u.rol = 'empleado' LOCK IN SHARE MODE"
                    );
                    $responsable->execute([$solicitud['empleado_id']]);
                    if (!(bool) $responsable->fetchColumn()) {
                        $responsableRetirado = $solicitud['empleado_id'];
                        $estadoNuevo = 'Pendiente';
                    }
                }
            } elseif ($estadoAnterior === 'Finalizada' && $estadoNuevo !== 'Finalizada') {
                throw new DomainException('Solo el administrador puede reabrir una solicitud finalizada.');
            }

            $cambio = $estadoAnterior !== $estadoNuevo;
            if ($cambio) {
                $guardar = $this->conexion->prepare('UPDATE solicitudes SET estado = ?, empleado_id = ? WHERE id = ?');
                $guardar->execute([$estadoNuevo, $responsableRetirado === null ? $solicitud['empleado_id'] : null, $this->id]);
                $historial = $this->conexion->prepare(
                    'INSERT INTO historial (solicitud_id, usuario_id, estado_anterior, estado_nuevo, nota_cierre, empleado_anterior_id)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $historial->execute([
                    $this->id, $usuarioId, $estadoAnterior, $estadoNuevo,
                    $estadoNuevo === 'Finalizada' ? $notaCierre : null, $responsableRetirado,
                ]);
            }
            $this->conexion->commit();
            return $cambio;
        } catch (Throwable $fallo) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $fallo;
        }
    }
}
