<?php

require_once __DIR__ . '/BaseModel.php';

class HistoriaSanitaria extends BaseModel
{
    public function obtenerTodas(?int $idResidente = null): array
    {
        $sql = 'SELECT r.id_residente, r.nombre, r.apellidos, r.estado, hs.id_historia,
                       hs.grupo_sanguineo, hs.antecedentes, hs.enfermedades, hs.alergias,
                       hs.observaciones, hs.fecha_actualizacion
                FROM residentes r
                LEFT JOIN historias_sanitarias hs ON hs.id_residente=r.id_residente';
        if ($idResidente !== null) {
            $sql .= ' WHERE r.id_residente = :id_residente';
            $consulta = $this->db->prepare($sql . ' ORDER BY r.apellidos, r.nombre');
            $consulta->execute([':id_residente' => $idResidente]);
        } else {
            $consulta = $this->db->query($sql . ' ORDER BY r.apellidos, r.nombre');
        }
        return $consulta->fetchAll();
    }

    public function obtenerMedicaciones(): array
    {
        $consulta = $this->db->query(
            'SELECT m.id_medicacion, hs.id_residente, r.nombre AS residente_nombre,
                    r.apellidos AS residente_apellidos, m.nombre, m.dosis, m.frecuencia,
                    m.fecha_inicio, m.fecha_fin, m.observaciones,
                    a.id_administracion, a.fecha_hora, a.estado AS administracion_estado,
                    a.observaciones AS administracion_observaciones
             FROM medicaciones m
             INNER JOIN historias_sanitarias hs ON hs.id_historia = m.id_historia
             INNER JOIN residentes r ON r.id_residente = hs.id_residente
             LEFT JOIN administraciones_medicacion a ON a.id_medicacion = m.id_medicacion
             ORDER BY m.fecha_inicio DESC, r.apellidos, r.nombre, a.fecha_hora DESC, a.id_administracion DESC'
        );
        $medicaciones = [];
        foreach ($consulta->fetchAll() as $fila) {
            $id = (int) $fila['id_medicacion'];
            if (!isset($medicaciones[$id])) {
                $medicaciones[$id] = [
                    'id_medicacion' => $fila['id_medicacion'],
                    'id_residente' => $fila['id_residente'],
                    'residente_nombre' => $fila['residente_nombre'],
                    'residente_apellidos' => $fila['residente_apellidos'],
                    'nombre' => $fila['nombre'],
                    'dosis' => $fila['dosis'],
                    'frecuencia' => $fila['frecuencia'],
                    'fecha_inicio' => $fila['fecha_inicio'],
                    'fecha_fin' => $fila['fecha_fin'],
                    'observaciones' => $fila['observaciones'],
                    'administraciones' => []
                ];
            }
            if ($fila['id_administracion'] !== null) {
                $medicaciones[$id]['administraciones'][] = [
                    'id_administracion' => $fila['id_administracion'],
                    'fecha_hora' => $fila['fecha_hora'],
                    'estado' => $fila['administracion_estado'],
                    'observaciones' => $fila['administracion_observaciones']
                ];
            }
        }
        return array_values($medicaciones);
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
            'SELECT m.fecha_inicio, m.fecha_fin, hs.id_historia, u.id_empleado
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
             (id_medicacion, fecha_hora, estado, id_empleado, id_usuario, observaciones)
             VALUES (:id_medicacion, :fecha_hora, :estado, :id_empleado, :id_usuario, :observaciones)'
        );
        $consulta->execute([
            ':id_medicacion' => $idMedicacion,
            ':fecha_hora' => $fecha,
            ':estado' => $estado,
            ':id_empleado' => $medicacion['id_empleado'],
            ':id_usuario' => $idUsuario,
            ':observaciones' => trim((string) ($datos['observaciones'] ?? '')) ?: null
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->registrarAuditoria('INSERT', 'administraciones_medicacion', $id, 'Registro de administración de medicación.');
        $this->registrarRegistroSanitario(
            (int) $medicacion['id_historia'],
            $idUsuario,
            $medicacion['id_empleado'] === null ? null : (int) $medicacion['id_empleado'],
            'Administración de medicación',
            'Administración registrada con estado: ' . $estado . '.'
        );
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

    public function guardar(int $idResidente, array $datos, int $idUsuario): void
    {
        $campos = ['grupo_sanguineo', 'antecedentes', 'enfermedades', 'alergias', 'observaciones'];
        $consulta = $this->db->prepare(
            'SELECT id_historia, grupo_sanguineo, antecedentes, enfermedades, alergias, observaciones
             FROM historias_sanitarias WHERE id_residente = :id LIMIT 1'
        );
        $consulta->execute([':id' => $idResidente]);
        $historia = $consulta->fetch();
        $parametros = [];
        $camposModificados = [];

        if ($historia) {
            $asignaciones = [];
            foreach ($campos as $campo) {
                if (!array_key_exists($campo, $datos)) {
                    continue;
                }
                $asignaciones[] = "{$campo} = :{$campo}";
                $parametros[":{$campo}"] = trim((string) $datos[$campo]) ?: null;
                if ((string) ($historia[$campo] ?? '') !== (string) ($parametros[":{$campo}"] ?? '')) {
                    $camposModificados[] = $campo;
                }
            }
            if ($asignaciones === []) {
                throw new InvalidArgumentException('No se han enviado datos sanitarios para actualizar.');
            }
            $sql = 'UPDATE historias_sanitarias SET ' . implode(', ', $asignaciones)
                . ', fecha_actualizacion=NOW() WHERE id_historia=:id_historia';
            $parametros[':id_historia'] = $historia['id_historia'];
        } else {
            foreach ($campos as $campo) {
                $parametros[":{$campo}"] = trim((string) ($datos[$campo] ?? '')) ?: null;
            }
            $sql = 'INSERT INTO historias_sanitarias (id_residente, grupo_sanguineo, antecedentes, enfermedades, alergias, observaciones, fecha_actualizacion) VALUES (:id_residente, :grupo_sanguineo, :antecedentes, :enfermedades, :alergias, :observaciones, NOW())';
            $parametros[':id_residente'] = $idResidente;
        }
        $guardar = $this->db->prepare($sql);
        $guardar->execute($parametros);
        $idHistoria = $historia ? (int) $historia['id_historia'] : (int) $this->db->lastInsertId();
        if (!$historia) {
            $camposModificados = array_values(array_filter(
                $campos,
                static fn(string $campo): bool => trim((string) ($datos[$campo] ?? '')) !== ''
            ));
        }
        $descripcion = $camposModificados
            ? 'Campos sanitarios modificados: ' . implode(', ', $camposModificados) . '.'
            : 'Registro inicial de información sanitaria.';
        $this->registrarAuditoria(
            $historia ? 'UPDATE' : 'INSERT',
            'historias_sanitarias',
            $idHistoria,
            $descripcion
        );
        $this->registrarRegistroSanitario(
            $idHistoria,
            $idUsuario,
            $this->obtenerEmpleadoUsuario($idUsuario),
            $historia ? 'Actualización de historia sanitaria' : 'Creación de historia sanitaria',
            $descripcion
        );
    }

    public function registrarConsulta(int $idUsuario, ?int $idResidente, bool $medicaciones = false): void
    {
        $entidad = $medicaciones ? 'medicaciones' : 'historias_sanitarias';
        $detalle = $medicaciones
            ? 'Consulta del listado de medicaciones.'
            : 'Consulta de historias sanitarias' . ($idResidente ? ' del residente ' . $idResidente : ' de todos los residentes') . '.';
        $this->registrarAuditoria('SELECT', $entidad, $idResidente, $detalle);
    }

    private function obtenerEmpleadoUsuario(int $idUsuario): ?int
    {
        $consulta = $this->db->prepare('SELECT id_empleado FROM usuarios WHERE id_usuario = :id');
        $consulta->execute([':id' => $idUsuario]);
        $empleado = $consulta->fetchColumn();
        return $empleado === false || $empleado === null ? null : (int) $empleado;
    }

    private function registrarRegistroSanitario(
        int $idHistoria,
        int $idUsuario,
        ?int $idEmpleado,
        string $tipo,
        string $descripcion
    ): void {
        $consulta = $this->db->prepare(
            'INSERT INTO registros_sanitarios
             (id_historia, id_empleado, id_usuario, fecha, tipo, descripcion)
             VALUES (:historia, :empleado, :usuario, NOW(), :tipo, :descripcion)'
        );
        $consulta->execute([
            ':historia' => $idHistoria,
            ':empleado' => $idEmpleado,
            ':usuario' => $idUsuario,
            ':tipo' => $tipo,
            ':descripcion' => $descripcion
        ]);
    }
}
