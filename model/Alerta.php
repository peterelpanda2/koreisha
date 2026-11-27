<?php

require_once __DIR__ . '/BaseModel.php';

class Alerta extends BaseModel
{
    public function sincronizarTareasPendientes(): void
    {
        $consulta = $this->db->query(
            "SELECT t.id_tarea, t.descripcion, t.prioridad, r.id_residente
             FROM tareas t
             INNER JOIN planes_cuidados pc ON pc.id_plan = t.id_plan
             INNER JOIN residentes r ON r.id_residente = pc.id_residente
             WHERE t.estado IN ('Pendiente', 'En curso')"
        );
        $tareas = $consulta->fetchAll();
        $bloquearTarea = $this->db->prepare(
            'SELECT estado FROM tareas WHERE id_tarea = :id_tarea FOR UPDATE'
        );
        $buscar = $this->db->prepare(
            "SELECT id_alerta FROM alertas
             WHERE id_tarea = :id_tarea AND tipo = 'Tarea pendiente'
               AND estado <> 'Resuelta'
             LIMIT 1"
        );
        $crear = $this->db->prepare(
            "INSERT INTO alertas
             (id_residente, id_incidencia, id_tarea, fecha, tipo, mensaje, prioridad, estado)
             VALUES (:id_residente, NULL, :id_tarea, NOW(), 'Tarea pendiente',
                     :mensaje, :prioridad, 'Pendiente')"
        );
        foreach ($tareas as $tarea) {
            $this->db->beginTransaction();
            try {
                $bloquearTarea->execute([':id_tarea' => $tarea['id_tarea']]);
                $estadoTarea = $bloquearTarea->fetchColumn();
                if (!in_array($estadoTarea, ['Pendiente', 'En curso'], true)) {
                    $this->db->commit();
                    continue;
                }
                $buscar->execute([':id_tarea' => $tarea['id_tarea']]);
                if ($buscar->fetchColumn()) {
                    $this->db->commit();
                    continue;
                }
                $crear->execute([
                    ':id_residente' => $tarea['id_residente'],
                    ':id_tarea' => $tarea['id_tarea'],
                    ':mensaje' => 'Tarea pendiente: ' . $tarea['descripcion'],
                    ':prioridad' => in_array($tarea['prioridad'], ['Alta', 'Urgente'], true)
                        ? $tarea['prioridad']
                        : 'Normal'
                ]);
                $id = (int) $this->db->lastInsertId();
                $this->registrarAuditoria('INSERT', 'alertas', $id, 'Alerta generada por tarea pendiente.');
                $this->db->commit();
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }
        }

        $resolver = $this->db->prepare(
            "UPDATE alertas a
             INNER JOIN tareas t ON t.id_tarea = a.id_tarea
             SET a.estado = 'Resuelta'
             WHERE a.tipo = 'Tarea pendiente' AND a.estado <> 'Resuelta'
               AND t.estado IN ('Completada', 'Cancelada')"
        );
        $resolver->execute();
    }

    public function obtenerResumenTareas(): array
    {
        $consulta = $this->db->query(
            "SELECT
                SUM(CASE WHEN estado = 'Pendiente' THEN 1 ELSE 0 END) AS alertas_pendientes,
                COUNT(*) AS tareas_con_alerta
             FROM alertas
             WHERE tipo = 'Tarea pendiente' AND estado <> 'Resuelta'"
        );
        $resumen = $consulta->fetch() ?: [];
        return [
            'alertas_pendientes' => (int) ($resumen['alertas_pendientes'] ?? 0),
            'tareas_con_alerta' => (int) ($resumen['tareas_con_alerta'] ?? 0)
        ];
    }

    public function obtenerTodas(): array
    {
        $consulta = $this->db->query(
            'SELECT a.*, r.nombre AS residente_nombre, r.apellidos AS residente_apellidos
             FROM alertas a
             LEFT JOIN residentes r ON r.id_residente = a.id_residente
             ORDER BY
               CASE a.estado WHEN "Pendiente" THEN 0 WHEN "Leida" THEN 1 ELSE 2 END,
               a.fecha DESC'
        );
        return $consulta->fetchAll();
    }

    public function marcar(int $idAlerta, string $estado): bool
    {
        if (!in_array($estado, ['Leida', 'Resuelta'], true)) {
            throw new InvalidArgumentException('Estado de alerta no válido.');
        }

        $consulta = $this->db->prepare(
            'UPDATE alertas SET estado = :estado WHERE id_alerta = :id'
        );
        $consulta->execute([':estado' => $estado, ':id' => $idAlerta]);
        if ($consulta->rowCount() > 0) {
            $this->registrarAuditoria('UPDATE', 'alertas', $idAlerta, 'Actualización del estado de una alerta.');
        }
        return $consulta->rowCount() > 0;
    }

    public function crearParaIncidencia(
        int $idResidente,
        int $idIncidencia,
        string $mensaje,
        string $prioridad = 'Alta'
    ): int {
        $consulta = $this->db->prepare(
            'INSERT INTO alertas
             (id_residente, id_incidencia, id_tarea, fecha, tipo, mensaje, prioridad, estado)
             VALUES (:residente, :incidencia, NULL, NOW(), "Incidencia", :mensaje, :prioridad, "Pendiente")'
        );
        $consulta->execute([
            ':residente' => $idResidente,
            ':incidencia' => $idIncidencia,
            ':mensaje' => $mensaje,
            ':prioridad' => $prioridad
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->registrarAuditoria('INSERT', 'alertas', $id, 'Generación automática de alerta por incidencia.');
        return $id;
    }
}
