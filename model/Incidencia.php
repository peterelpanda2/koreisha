<?php

require_once __DIR__ . '/BaseModel.php';

class Incidencia extends BaseModel
{
    public function obtenerTodas(array $filtros = []): array
    {
        $sql = 'SELECT i.*, r.nombre AS residente_nombre, r.apellidos AS residente_apellidos
                FROM incidencias i INNER JOIN residentes r ON r.id_residente=i.id_residente';
        $where = [];
        $parametros = [];
        foreach (['residente' => 'i.id_residente', 'estado' => 'i.estado', 'gravedad' => 'i.gravedad'] as $filtro => $columna) {
            if (($filtros[$filtro] ?? '') !== '') {
                $where[] = $columna . ' = :' . $filtro;
                $parametros[':' . $filtro] = $filtros[$filtro];
            }
        }
        if (($filtros['desde'] ?? '') !== '') {
            $where[] = 'i.fecha >= :desde';
            $parametros[':desde'] = $filtros['desde'] . ' 00:00:00';
        }
        if (($filtros['hasta'] ?? '') !== '') {
            $where[] = 'i.fecha < DATE_ADD(:hasta, INTERVAL 1 DAY)';
            $parametros[':hasta'] = $filtros['hasta'];
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY i.fecha DESC';
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    public function crear(array $datos, int $idUsuario): int
    {
        $tipo = trim((string) ($datos['tipo'] ?? ''));
        $gravedad = trim((string) ($datos['gravedad'] ?? ''));
        $estado = (string) ($datos['estado'] ?? 'Pendiente');
        if (mb_strlen($tipo, 'UTF-8') > 80) {
            throw new InvalidArgumentException('El tipo de incidencia supera la longitud permitida.');
        }
        if ($gravedad !== '' && !in_array($gravedad, ['Baja', 'Media', 'Alta'], true)) {
            throw new InvalidArgumentException('La gravedad de la incidencia no es válida.');
        }
        if (!in_array($estado, ['Pendiente', 'En seguimiento', 'Resuelta'], true)) {
            throw new InvalidArgumentException('El estado de la incidencia no es válido.');
        }
        $fecha = trim((string) ($datos['fecha'] ?? ''));
        if ($fecha === '') {
            $fecha = date('Y-m-d H:i:s');
        } else {
            $fecha = str_replace('T', ' ', $fecha);
            if (strlen($fecha) === 16) {
                $fecha .= ':00';
            }
            $valor = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $fecha);
            $errores = DateTimeImmutable::getLastErrors();
            if ($valor === false
                || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))
                || $valor->format('Y-m-d H:i:s') !== $fecha) {
                throw new InvalidArgumentException('La fecha de incidencia no es válida.');
            }
        }
        $consulta = $this->db->prepare(
            'INSERT INTO incidencias
             (id_residente, id_empleado, id_usuario, fecha, tipo, descripcion, gravedad, medidas_adoptadas, estado)
             VALUES (:id_residente, :id_empleado, :id_usuario, :fecha, :tipo, :descripcion, :gravedad, :medidas_adoptadas, :estado)'
        );
        $consulta->execute([
            ':id_residente' => $datos['id_residente'],
            ':id_empleado' => !empty($datos['id_empleado']) ? $datos['id_empleado'] : null,
            ':id_usuario' => $idUsuario,
            ':fecha' => $fecha,
            ':tipo' => $tipo !== '' ? $tipo : null,
            ':descripcion' => trim($datos['descripcion']),
            ':gravedad' => $gravedad !== '' ? $gravedad : null,
            ':medidas_adoptadas' => $datos['medidas_adoptadas'] ?: null,
            ':estado' => $estado
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->registrarAuditoria(
            'INSERT',
            'incidencias',
            $id,
            'Incidencia registrada para residente ' . (int) $datos['id_residente']
                . ' (tipo: ' . (string) ($datos['tipo'] ?? 'no especificado')
                . ', gravedad: ' . (string) ($datos['gravedad'] ?? 'no especificada') . ').'
        );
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
            $this->registrarAuditoria(
                'UPDATE',
                'incidencias',
                $id,
                'Seguimiento actualizado (estado: ' . $estado . '; medidas adoptadas modificadas).'
            );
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
