<?php

require_once __DIR__ . '/BaseModel.php';

class Tarea extends BaseModel
{
    public function obtenerTodas(): array
    {
        $consulta = $this->db->query('SELECT t.*, r.nombre AS residente_nombre, r.apellidos AS residente_apellidos FROM tareas t INNER JOIN planes_cuidados pc ON pc.id_plan=t.id_plan INNER JOIN residentes r ON r.id_residente=pc.id_residente ORDER BY t.fecha_programada DESC');
        return $consulta->fetchAll();
    }

    public function crear(array $datos): int
    {
        $consulta = $this->db->prepare(
            'INSERT INTO tareas
             (id_plan, descripcion, tipo, turno, fecha_programada, prioridad, estado, observaciones)
             VALUES (:id_plan, :descripcion, :tipo, :turno, :fecha_programada, :prioridad, :estado, :observaciones)'
        );
        $consulta->execute([
            ':id_plan' => $datos['id_plan'],
            ':descripcion' => trim($datos['descripcion']),
            ':tipo' => $datos['tipo'] ?? 'Otro',
            ':turno' => $datos['turno'] ?: null,
            ':fecha_programada' => $datos['fecha_programada'] ?: null,
            ':prioridad' => $datos['prioridad'] ?? 'Normal',
            ':estado' => $datos['estado'] ?? 'Pendiente',
            ':observaciones' => $datos['observaciones'] ?: null
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->registrarAuditoria('INSERT', 'tareas', $id, 'Creación de tarea.');
        return $id;
    }

    public function cambiarEstado(int $id, string $estado): bool
    {
        if (!in_array($estado, ['Pendiente', 'En curso', 'Completada', 'Cancelada'], true)) {
            throw new InvalidArgumentException('Estado de tarea no válido.');
        }
        $consulta = $this->db->prepare('UPDATE tareas SET estado = :estado WHERE id_tarea = :id');
        $consulta->execute([':estado' => $estado, ':id' => $id]);
        $actualizada = $consulta->rowCount() > 0;
        if ($actualizada) {
            $this->registrarAuditoria('UPDATE', 'tareas', $id, 'Cambio de estado de tarea.');
        }
        if (!$actualizada) {
            $consulta = $this->db->prepare('SELECT 1 FROM tareas WHERE id_tarea = :id');
            $consulta->execute([':id' => $id]);
            return (bool) $consulta->fetchColumn();
        }
        return true;
    }

    public function asignar(int $idTarea, int $idEmpleado): bool
    {
        $consulta = $this->db->prepare(
            'INSERT INTO asignaciones_tareas
             (id_tarea, id_empleado, fecha_asignacion, fecha_finalizacion, estado)
             VALUES (:tarea, :empleado, NOW(), NULL, "Asignada")
             ON DUPLICATE KEY UPDATE fecha_asignacion = NOW(), fecha_finalizacion = NULL, estado = "Asignada"'
        );
        $consulta->execute([':tarea' => $idTarea, ':empleado' => $idEmpleado]);
        $this->registrarAuditoria('UPDATE', 'asignaciones_tareas', $idTarea, 'Asignación o reasignación de tarea.');
        return true;
    }
}
