<?php
final class Empleado
{
    public function __construct(private PDO $conexion)
    {
    }

    public function buscar(int $id): array|false
    {
        $consulta = $this->conexion->prepare(
            "SELECT u.nombre, u.correo, u.activo, e.especialidad, e.disponible
             FROM empleados e JOIN usuarios u ON u.id = e.usuario_id
             WHERE e.id = ? AND u.rol = 'empleado'"
        );
        $consulta->execute([$id]);
        return $consulta->fetch(PDO::FETCH_ASSOC);
    }

    public function solicitudesAbiertas(int $id): array
    {
        $consulta = $this->conexion->prepare(
            "SELECT s.id, s.estado, v.nombre AS servicio
             FROM solicitudes s JOIN servicios v ON v.id = s.servicio_id
             WHERE s.empleado_id = ? AND s.estado <> 'Finalizada' ORDER BY s.id"
        );
        $consulta->execute([$id]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function desactivar(int $id): bool
    {
        $this->conexion->beginTransaction();
        try {
            // La asignación también bloquea la cuenta antes de guardar un trabajo nuevo.
            $consulta = $this->conexion->prepare(
                "SELECT u.id FROM empleados e JOIN usuarios u ON u.id = e.usuario_id
                 WHERE e.id = ? AND u.rol = 'empleado' AND u.activo = 1 FOR UPDATE"
            );
            $consulta->execute([$id]);
            $usuarioId = $consulta->fetchColumn();
            $abiertas = $this->conexion->prepare(
                "SELECT id FROM solicitudes WHERE empleado_id = ? AND estado <> 'Finalizada' LIMIT 1 FOR UPDATE"
            );
            $abiertas->execute([$id]);
            if (!$usuarioId || $abiertas->fetchColumn() !== false) {
                $this->conexion->rollBack();
                return false;
            }
            $cambiar = $this->conexion->prepare('UPDATE usuarios SET activo = 0 WHERE id = ?');
            $cambiar->execute([$usuarioId]);
            $this->conexion->commit();
            return true;
        } catch (Throwable $fallo) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $fallo;
        }
    }

    public function registrar(string $nombre, string $correo, string $clave, string $especialidad, bool $disponible): void
    {
        $hash = password_hash($clave, PASSWORD_DEFAULT);
        // Si falla la ficha, también se revierte la creación de la cuenta.
        $this->conexion->beginTransaction();
        try {
            $cuenta = $this->conexion->prepare(
                "INSERT INTO usuarios (nombre, correo, clave_hash, rol) VALUES (?, ?, ?, 'empleado')"
            );
            $cuenta->execute([$nombre, $correo, $hash]);
            $usuarioId = $this->conexion->lastInsertId();
            $ficha = $this->conexion->prepare('INSERT INTO empleados (usuario_id, especialidad, disponible) VALUES (?, ?, ?)');
            $ficha->execute([$usuarioId, $especialidad, (int) $disponible]);
            $this->conexion->commit();
        } catch (Throwable $fallo) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $fallo;
        }
    }

    public function actualizar(int $id, string $nombre, string $correo, string $especialidad, bool $disponible): bool
    {
        $guardar = $this->conexion->prepare(
            "UPDATE empleados e JOIN usuarios u ON u.id = e.usuario_id
             SET u.nombre = ?, u.correo = ?, e.especialidad = ?, e.disponible = ?
             WHERE e.id = ? AND u.rol = 'empleado' AND u.activo = 1"
        );
        $guardar->execute([$nombre, $correo, $especialidad, (int) $disponible, $id]);
        return $guardar->rowCount() > 0;
    }
}
