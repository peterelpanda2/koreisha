<?php

require_once __DIR__ . '/BaseModel.php';

class Tarea extends BaseModel
{
    public function obtenerTodas(array $filtros = []): array
    {
        $sql = 'SELECT t.*, r.nombre AS residente_nombre, r.apellidos AS residente_apellidos
                FROM tareas t
                INNER JOIN planes_cuidados pc ON pc.id_plan=t.id_plan
                INNER JOIN residentes r ON r.id_residente=pc.id_residente';
        $where = [];
        $parametros = [];
        if (($filtros['turno'] ?? '') !== '') {
            $where[] = 't.turno = :turno';
            $parametros[':turno'] = $filtros['turno'];
        }
        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 't.estado = :estado';
            $parametros[':estado'] = $filtros['estado'];
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY t.fecha_programada DESC';
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    public function crear(array $datos): int
    {
        $tipo = (string) ($datos['tipo'] ?? 'Otro');
        $prioridad = (string) ($datos['prioridad'] ?? 'Normal');
        $estado = (string) ($datos['estado'] ?? 'Pendiente');
        $turno = (string) ($datos['turno'] ?? '');
        if (!in_array($tipo, ['Higiene', 'Alimentacion', 'Medicacion', 'Movilidad', 'Otro'], true)) {
            throw new InvalidArgumentException('El tipo de tarea no es válido.');
        }
        if (!in_array($prioridad, ['Baja', 'Normal', 'Alta', 'Urgente'], true)) {
            throw new InvalidArgumentException('La prioridad de la tarea no es válida.');
        }
        if (!in_array($estado, ['Pendiente', 'En curso', 'Completada', 'Cancelada'], true)) {
            throw new InvalidArgumentException('El estado de la tarea no es válido.');
        }
        if ($turno !== '' && !in_array($turno, ['Mañana', 'Tarde', 'Noche'], true)) {
            throw new InvalidArgumentException('El turno de la tarea no es válido.');
        }
        $fechaProgramada = trim((string) ($datos['fecha_programada'] ?? ''));
        if ($fechaProgramada !== '') {
            $fechaProgramada = str_replace('T', ' ', $fechaProgramada);
            if (strlen($fechaProgramada) === 16) {
                $fechaProgramada .= ':00';
            }
            $fecha = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $fechaProgramada);
            $errores = DateTimeImmutable::getLastErrors();
            if ($fecha === false
                || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))
                || $fecha->format('Y-m-d H:i:s') !== $fechaProgramada) {
                throw new InvalidArgumentException('La fecha programada de la tarea no es válida.');
            }
        } else {
            $fechaProgramada = null;
        }
        $consulta = $this->db->prepare(
            'INSERT INTO tareas
             (id_plan, descripcion, tipo, turno, fecha_programada, prioridad, estado, observaciones)
             VALUES (:id_plan, :descripcion, :tipo, :turno, :fecha_programada, :prioridad, :estado, :observaciones)'
        );
        $consulta->execute([
            ':id_plan' => $datos['id_plan'],
            ':descripcion' => trim($datos['descripcion']),
            ':tipo' => $tipo,
            ':turno' => $turno !== '' ? $turno : null,
            ':fecha_programada' => $fechaProgramada,
            ':prioridad' => $prioridad,
            ':estado' => $estado,
            ':observaciones' => $datos['observaciones'] ?: null
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->registrarAuditoria(
            'INSERT',
            'tareas',
            $id,
            'Tarea creada (plan: ' . (int) $datos['id_plan']
                . ', tipo: ' . $tipo
                . ', turno: ' . ($turno !== '' ? $turno : 'sin turno')
                . ', prioridad: ' . $prioridad
                . ', fecha programada: ' . ($fechaProgramada ?? 'sin fecha') . ').'
        );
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
            $this->registrarAuditoria('UPDATE', 'tareas', $id, 'Estado de tarea cambiado a: ' . $estado . '.');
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
