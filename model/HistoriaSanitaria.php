<?php

require_once __DIR__ . '/BaseModel.php';

class HistoriaSanitaria extends BaseModel
{
    public function obtenerTodas(): array
    {
        $consulta = $this->db->query('SELECT r.id_residente, r.nombre, r.apellidos, hs.id_historia, hs.grupo_sanguineo, hs.antecedentes, hs.enfermedades, hs.alergias, hs.observaciones, hs.fecha_actualizacion FROM residentes r LEFT JOIN historias_sanitarias hs ON hs.id_residente=r.id_residente ORDER BY r.apellidos, r.nombre');
        return $consulta->fetchAll();
    }

    public function obtenerMedicaciones(): array
    {
        $consulta = $this->db->query(
            'SELECT m.id_medicacion, hs.id_residente, r.nombre AS residente_nombre,
                    r.apellidos AS residente_apellidos, m.nombre, m.dosis, m.frecuencia,
                    m.fecha_inicio, m.fecha_fin, m.observaciones
             FROM medicaciones m
             INNER JOIN historias_sanitarias hs ON hs.id_historia = m.id_historia
             INNER JOIN residentes r ON r.id_residente = hs.id_residente
             ORDER BY m.fecha_inicio DESC, r.apellidos, r.nombre'
        );
        $medicaciones = $consulta->fetchAll();
        $consultaAdministraciones = $this->db->prepare(
            'SELECT id_administracion, fecha_hora, estado, observaciones
             FROM administraciones_medicacion
             WHERE id_medicacion = :id_medicacion
             ORDER BY fecha_hora DESC, id_administracion DESC'
        );
        foreach ($medicaciones as &$medicacion) {
            $consultaAdministraciones->execute([':id_medicacion' => $medicacion['id_medicacion']]);
            $medicacion['administraciones'] = $consultaAdministraciones->fetchAll();
        }
        unset($medicacion);
        return $medicaciones;
    }

    public function crearMedicacion(int $idResidente, array $datos): int
    {
        $consulta = $this->db->prepare(
            'SELECT id_historia FROM historias_sanitarias WHERE id_residente = :id LIMIT 1'
        );
        $consulta->execute([':id' => $idResidente]);
        $idHistoria = $consulta->fetchColumn();
        if (!$idHistoria) {
            throw new InvalidArgumentException('El residente debe tener una historia sanitaria antes de prescribir medicación.');
        }
        $fechaInicio = $this->normalizarFecha($datos['fecha_inicio'] ?? null);
        $fechaFin = $this->normalizarFecha($datos['fecha_fin'] ?? null);
        if ($fechaInicio !== null && $fechaFin !== null && $fechaFin < $fechaInicio) {
            throw new InvalidArgumentException('La fecha de fin no puede ser anterior a la de inicio.');
        }
        $consulta = $this->db->prepare(
            'INSERT INTO medicaciones
             (id_historia, nombre, dosis, frecuencia, fecha_inicio, fecha_fin, observaciones)
             VALUES (:id_historia, :nombre, :dosis, :frecuencia, :fecha_inicio, :fecha_fin, :observaciones)'
        );
        $consulta->execute([
            ':id_historia' => $idHistoria,
            ':nombre' => trim((string) $datos['nombre']),
            ':dosis' => trim((string) ($datos['dosis'] ?? '')) ?: null,
            ':frecuencia' => trim((string) ($datos['frecuencia'] ?? '')) ?: null,
            ':fecha_inicio' => $fechaInicio,
            ':fecha_fin' => $fechaFin,
            ':observaciones' => trim((string) ($datos['observaciones'] ?? '')) ?: null
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->registrarAuditoria('INSERT', 'medicaciones', $id, 'Prescripción de medicación registrada.');
        return $id;
    }

    public function registrarAdministracion(int $idMedicacion, array $datos, int $idUsuario): int
    {
        $estado = trim((string) ($datos['estado'] ?? ''));
        if (!in_array($estado, ['Administrada', 'Omitida', 'Rechazada'], true)) {
            throw new InvalidArgumentException('El estado de administración no es válido.');
        }
        $fecha = trim((string) ($datos['fecha_hora'] ?? ''));
        if ($fecha === '') {
            $fecha = date('Y-m-d H:i:s');
        } else {
            $fecha = str_replace('T', ' ', $fecha);
            if (strlen($fecha) === 16) {
                $fecha .= ':00';
            }
            $valor = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $fecha);
            $errores = \DateTimeImmutable::getLastErrors();
            if (!$valor || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))) {
                throw new InvalidArgumentException('La fecha y hora de administración no son válidas.');
            }
        }
        $consulta = $this->db->prepare(
            'SELECT m.fecha_inicio, m.fecha_fin, u.id_empleado
             FROM medicaciones m
             INNER JOIN historias_sanitarias hs ON hs.id_historia = m.id_historia
             LEFT JOIN usuarios u ON u.id_usuario = :id_usuario
             WHERE m.id_medicacion = :id'
        );
        $consulta->execute([':id_usuario' => $idUsuario, ':id' => $idMedicacion]);
        $medicacion = $consulta->fetch();
        if (!$medicacion) {
            throw new InvalidArgumentException('No se encuentra la prescripción.');
        }
        $fechaAdministracion = substr($fecha, 0, 10);
        if (($medicacion['fecha_inicio'] !== null && $fechaAdministracion < $medicacion['fecha_inicio'])
            || ($medicacion['fecha_fin'] !== null && $fechaAdministracion > $medicacion['fecha_fin'])) {
            throw new InvalidArgumentException('La administración queda fuera de las fechas de la prescripción.');
        }
        $consulta = $this->db->prepare(
            'INSERT INTO administraciones_medicacion
             (id_medicacion, fecha_hora, estado, id_empleado, observaciones)
             VALUES (:id_medicacion, :fecha_hora, :estado, :id_empleado, :observaciones)'
        );
        $consulta->execute([
            ':id_medicacion' => $idMedicacion,
            ':fecha_hora' => $fecha,
            ':estado' => $estado,
            ':id_empleado' => $medicacion['id_empleado'],
            ':observaciones' => trim((string) ($datos['observaciones'] ?? '')) ?: null
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->registrarAuditoria('INSERT', 'administraciones_medicacion', $id, 'Registro de administración de medicación.');
        return $id;
    }

    private function normalizarFecha($fecha): ?string
    {
        $fecha = trim((string) ($fecha ?? ''));
        if ($fecha === '') {
            return null;
        }
        $valor = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $errores = \DateTimeImmutable::getLastErrors();
        if ($valor === false
            || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))
            || $valor->format('Y-m-d') !== $fecha) {
            throw new InvalidArgumentException('La fecha de prescripción no es válida.');
        }
        return $fecha;
    }

    public function guardar(int $idResidente, array $datos): void
    {
        $consulta = $this->db->prepare('SELECT id_historia FROM historias_sanitarias WHERE id_residente=:id LIMIT 1');
        $consulta->execute([':id' => $idResidente]);
        $historia = $consulta->fetch();
        $parametros = [':grupo_sanguineo' => $datos['grupo_sanguineo'] ?: null, ':antecedentes' => $datos['antecedentes'] ?: null, ':enfermedades' => $datos['enfermedades'] ?: null, ':alergias' => $datos['alergias'] ?: null, ':observaciones' => $datos['observaciones'] ?: null];

        if ($historia) {
            $sql = 'UPDATE historias_sanitarias SET grupo_sanguineo=:grupo_sanguineo, antecedentes=:antecedentes, enfermedades=:enfermedades, alergias=:alergias, observaciones=:observaciones, fecha_actualizacion=NOW() WHERE id_historia=:id_historia';
            $parametros[':id_historia'] = $historia['id_historia'];
        } else {
            $sql = 'INSERT INTO historias_sanitarias (id_residente, grupo_sanguineo, antecedentes, enfermedades, alergias, observaciones, fecha_actualizacion) VALUES (:id_residente, :grupo_sanguineo, :antecedentes, :enfermedades, :alergias, :observaciones, NOW())';
            $parametros[':id_residente'] = $idResidente;
        }
        $guardar = $this->db->prepare($sql);
        $guardar->execute($parametros);
        $this->registrarAuditoria(
            $historia ? 'UPDATE' : 'INSERT',
            'historias_sanitarias',
            $historia ? (int) $historia['id_historia'] : null,
            'Actualización de información sanitaria autorizada.'
        );
    }
}
