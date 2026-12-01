<?php

require_once __DIR__ . '/BaseModel.php';

class GestionCatalogo extends BaseModel
{
    public function obtenerEmpleadosActivos(): array
    {
        return $this->db->query(
            "SELECT id_empleado, nombre, apellidos, puesto
             FROM empleados WHERE estado = 'Activo'
             ORDER BY apellidos, nombre"
        )->fetchAll();
    }

    public function obtenerPlanesActivos(): array
    {
        return $this->db->query(
            "SELECT pc.id_plan, pc.id_residente, pc.fecha_creacion, pc.fecha_revision,
                    pc.objetivos, pc.observaciones, r.nombre AS residente_nombre,
                    r.apellidos AS residente_apellidos
             FROM planes_cuidados pc
             INNER JOIN residentes r ON r.id_residente = pc.id_residente
             WHERE pc.estado = 'Activo' AND r.estado = 'Activo'
             ORDER BY pc.fecha_creacion DESC, pc.id_plan DESC"
        )->fetchAll();
    }

    public function obtenerResidentesActivos(): array
    {
        return $this->db->query(
            "SELECT id_residente, nombre, apellidos
             FROM residentes WHERE estado = 'Activo'
             ORDER BY apellidos, nombre"
        )->fetchAll();
    }

    public function planActivoExiste(int $idPlan): bool
    {
        $consulta = $this->db->prepare(
            "SELECT 1 FROM planes_cuidados pc
             INNER JOIN residentes r ON r.id_residente = pc.id_residente
             WHERE pc.id_plan = :plan AND pc.estado = 'Activo' AND r.estado = 'Activo'"
        );
        $consulta->execute([':plan' => $idPlan]);
        return (bool) $consulta->fetchColumn();
    }

    public function empleadoActivoExiste(int $idEmpleado): bool
    {
        $consulta = $this->db->prepare(
            "SELECT 1 FROM empleados WHERE id_empleado = :empleado AND estado = 'Activo'"
        );
        $consulta->execute([':empleado' => $idEmpleado]);
        return (bool) $consulta->fetchColumn();
    }

    public function crearEmpleado(array $datos): int
    {
        $consulta = $this->db->prepare(
            "INSERT INTO empleados (nombre, apellidos, dni, telefono, email, puesto, estado)
             VALUES (:nombre, :apellidos, :dni, :telefono, :email, :puesto, 'Activo')"
        );
        $consulta->execute([
            ':nombre' => trim((string) $datos['nombre']),
            ':apellidos' => trim((string) $datos['apellidos']),
            ':dni' => trim((string) ($datos['dni'] ?? '')) ?: null,
            ':telefono' => trim((string) ($datos['telefono'] ?? '')) ?: null,
            ':email' => trim((string) ($datos['email'] ?? '')) ?: null,
            ':puesto' => trim((string) ($datos['puesto'] ?? '')) ?: null
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->registrarAuditoria('INSERT', 'empleados', $id, 'Alta de empleado.');
        return $id;
    }

    public function crearPlan(array $datos): int
    {
        $residente = $this->db->prepare(
            "SELECT 1 FROM residentes WHERE id_residente = :id AND estado = 'Activo'"
        );
        $residente->execute([':id' => (int) $datos['id_residente']]);
        if (!$residente->fetchColumn()) {
            throw new InvalidArgumentException('El residente seleccionado no está activo.');
        }

        $fechaCreacion = trim((string) ($datos['fecha_creacion'] ?? ''));
        $fechaRevision = trim((string) ($datos['fecha_revision'] ?? ''));
        foreach (['fecha_creacion' => $fechaCreacion, 'fecha_revision' => $fechaRevision] as $campo => $fecha) {
            if ($fecha !== '' && !$this->fechaValida($fecha)) {
                throw new InvalidArgumentException('La fecha del plan no es válida.');
            }
        }
        if ($fechaCreacion === '') {
            $fechaCreacion = date('Y-m-d');
        }
        if ($fechaRevision !== '' && $fechaRevision < $fechaCreacion) {
            throw new InvalidArgumentException('La fecha de revisión no puede ser anterior a la de creación.');
        }

        $consulta = $this->db->prepare(
            "INSERT INTO planes_cuidados
             (id_residente, fecha_creacion, fecha_revision, objetivos, observaciones, estado)
             VALUES (:residente, :creacion, :revision, :objetivos, :observaciones, 'Activo')"
        );
        $consulta->execute([
            ':residente' => (int) $datos['id_residente'],
            ':creacion' => $fechaCreacion,
            ':revision' => $fechaRevision ?: null,
            ':objetivos' => trim((string) ($datos['objetivos'] ?? '')) ?: null,
            ':observaciones' => trim((string) ($datos['observaciones'] ?? '')) ?: null
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->registrarAuditoria('INSERT', 'planes_cuidados', $id, 'Creación de plan de cuidados.');
        return $id;
    }

    private function fechaValida(string $fecha): bool
    {
        $valor = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $errores = DateTimeImmutable::getLastErrors();
        return $valor !== false
            && ($errores === false || ($errores['warning_count'] === 0 && $errores['error_count'] === 0))
            && $valor->format('Y-m-d') === $fecha;
    }
}
