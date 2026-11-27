<?php

require_once __DIR__ . '/BaseModel.php';

class Incidencia extends BaseModel
{
    public function obtenerTodas(): array
    {
        $consulta = $this->db->query('SELECT i.*, r.nombre AS residente_nombre, r.apellidos AS residente_apellidos FROM incidencias i INNER JOIN residentes r ON r.id_residente=i.id_residente ORDER BY i.fecha DESC');
        return $consulta->fetchAll();
    }

    public function crear(array $datos): int
    {
        $consulta = $this->db->prepare('INSERT INTO incidencias (id_residente, id_empleado, fecha, tipo, descripcion, gravedad, medidas_adoptadas, estado) VALUES (:id_residente, :id_empleado, :fecha, :tipo, :descripcion, :gravedad, :medidas_adoptadas, :estado)');
        $consulta->execute([':id_residente' => $datos['id_residente'], ':id_empleado' => $datos['id_empleado'] ?: null, ':fecha' => $datos['fecha'] ?: date('Y-m-d H:i:s'), ':tipo' => $datos['tipo'] ?: null, ':descripcion' => trim($datos['descripcion']), ':gravedad' => $datos['gravedad'] ?: null, ':medidas_adoptadas' => $datos['medidas_adoptadas'] ?: null, ':estado' => $datos['estado'] ?? 'Pendiente']);
        $id = (int) $this->db->lastInsertId();
        $this->registrarAuditoria('INSERT', 'incidencias', $id, 'Registro de incidencia.');
        return $id;
    }

    public function actualizarSeguimiento(int $id, string $estado, string $medidas): bool
    {
        if (!in_array($estado, ['Pendiente', 'En seguimiento', 'Resuelta'], true)) {
            throw new InvalidArgumentException('Estado de incidencia no válido.');
        }
        $this->db->beginTransaction();
        try {
            $consulta = $this->db->prepare(
                'UPDATE incidencias
                 SET estado = :estado, medidas_adoptadas = :medidas
                 WHERE id_incidencia = :id'
            );
            $consulta->execute([
                ':estado' => $estado,
                ':medidas' => trim($medidas) !== '' ? trim($medidas) : null,
                ':id' => $id
            ]);
            if ($consulta->rowCount() === 0) {
                $consulta = $this->db->prepare('SELECT 1 FROM incidencias WHERE id_incidencia = :id');
                $consulta->execute([':id' => $id]);
                if (!$consulta->fetchColumn()) {
                    $this->db->rollBack();
                    return false;
                }
            }
            if ($estado === 'Resuelta') {
                $consulta = $this->db->prepare(
                    "SELECT id_alerta FROM alertas
                     WHERE id_incidencia = :id AND estado <> 'Resuelta'"
                );
                $consulta->execute([':id' => $id]);
                $alertas = $consulta->fetchAll(PDO::FETCH_COLUMN);
                $consulta = $this->db->prepare(
                    "UPDATE alertas SET estado = 'Resuelta'
                     WHERE id_incidencia = :id AND estado <> 'Resuelta'"
                );
                $consulta->execute([':id' => $id]);
                foreach ($alertas as $idAlerta) {
                    $this->registrarAuditoria('UPDATE', 'alertas', (int) $idAlerta, 'Alerta resuelta al cerrar la incidencia.');
                }
            }
            $this->registrarAuditoria('UPDATE', 'incidencias', $id, 'Seguimiento de incidencia actualizado.');
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
