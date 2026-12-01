<?php

require_once __DIR__ . '/BaseModel.php';

class Residente extends BaseModel
{
    public function obtenerTodos(): array
    {
        $consulta = $this->db->query('SELECT id_residente, nombre, apellidos, dni, fecha_nacimiento, direccion, telefono, fecha_ingreso, fecha_baja, estado, foto_perfil FROM residentes ORDER BY apellidos, nombre');
        return $consulta->fetchAll();
    }

    public function buscar(string $texto = '', string $estado = '', ?int $habitacion = null): array
    {
        $sql = 'SELECT DISTINCT r.id_residente, r.nombre, r.apellidos, r.dni,
                       r.fecha_nacimiento, r.direccion, r.telefono, r.fecha_ingreso,
                       r.fecha_baja, r.estado, r.foto_perfil,
                       h.id_habitacion, h.numero AS habitacion
                FROM residentes r
                LEFT JOIN estancias e ON e.id_residente = r.id_residente AND e.fecha_salida IS NULL
                LEFT JOIN habitaciones h ON h.id_habitacion = e.id_habitacion';
        $condiciones = [];
        $parametros = [];

        if ($texto !== '') {
            $condiciones[] = '(r.nombre LIKE :texto OR r.apellidos LIKE :texto
                               OR r.dni LIKE :texto OR CAST(r.id_residente AS CHAR) LIKE :texto)';
            $parametros[':texto'] = '%' . $texto . '%';
        }
        if ($estado !== '') {
            $condiciones[] = 'r.estado = :estado';
            $parametros[':estado'] = $estado;
        }
        if ($habitacion !== null) {
            $condiciones[] = 'e.id_habitacion = :habitacion';
            $parametros[':habitacion'] = $habitacion;
        }
        if ($condiciones !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $condiciones);
        }
        $sql .= ' ORDER BY r.apellidos, r.nombre';

        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    public function obtenerFicha(int $id): ?array
    {
        $consulta = $this->db->prepare(
            'SELECT r.*, h.id_habitacion, h.numero AS habitacion,
                    e.fecha_entrada AS habitacion_desde
             FROM residentes r
             LEFT JOIN estancias e
               ON e.id_residente = r.id_residente AND e.fecha_salida IS NULL
             LEFT JOIN habitaciones h ON h.id_habitacion = e.id_habitacion
             WHERE r.id_residente = :id
             LIMIT 1'
        );
        $consulta->execute([':id' => $id]);
        $ficha = $consulta->fetch();
        if (!$ficha) {
            return null;
        }

        $consulta = $this->db->prepare(
            'SELECT e.id_estancia, e.fecha_entrada, e.fecha_salida, e.observaciones,
                    h.id_habitacion, h.numero AS habitacion
             FROM estancias e
             INNER JOIN habitaciones h ON h.id_habitacion = e.id_habitacion
             WHERE e.id_residente = :id
             ORDER BY e.fecha_entrada DESC, e.id_estancia DESC'
        );
        $consulta->execute([':id' => $id]);
        $ficha['estancias'] = $consulta->fetchAll();

        $consulta = $this->db->prepare(
            'SELECT id_preferencia, categoria, descripcion, observaciones
             FROM preferencias
             WHERE id_residente = :id
             ORDER BY categoria, id_preferencia'
        );
        $consulta->execute([':id' => $id]);
        $ficha['preferencias'] = $consulta->fetchAll();

        $consulta = $this->db->prepare(
            'SELECT id_contacto, nombre, apellidos, parentesco, telefono, email,
                    contacto_principal
             FROM contactos
             WHERE id_residente = :id
             ORDER BY contacto_principal DESC, apellidos, nombre'
        );
        $consulta->execute([':id' => $id]);
        $ficha['contactos'] = $consulta->fetchAll();

        $consulta = $this->db->prepare(
            'SELECT numero_expediente, fecha_alta, tipo_ingreso,
                    entidad_responsable, observaciones
             FROM datos_administrativos
             WHERE id_residente = :id
             LIMIT 1'
        );
        $consulta->execute([':id' => $id]);
        $ficha['datos_administrativos'] = $consulta->fetch() ?: [];

        return $ficha;
    }

    public function obtenerHabitaciones(): array
    {
        $consulta = $this->db->query(
            'SELECT h.id_habitacion, h.numero, h.planta, h.capacidad, h.estado,
                    COUNT(e.id_estancia) AS ocupadas
             FROM habitaciones h
             LEFT JOIN estancias e
               ON e.id_habitacion = h.id_habitacion AND e.fecha_salida IS NULL
             GROUP BY h.id_habitacion, h.numero, h.planta, h.capacidad, h.estado
             ORDER BY h.planta, h.numero'
        );
        return $consulta->fetchAll();
    }

    public function guardarContacto(int $idResidente, array $datos, ?int $idContacto = null): int
    {
        $nombre = trim((string) ($datos['nombre'] ?? ''));
        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre del contacto es obligatorio.');
        }
        $this->db->beginTransaction();
        try {
            $consulta = $this->db->prepare('SELECT id_residente FROM residentes WHERE id_residente = :id FOR UPDATE');
            $consulta->execute([':id' => $idResidente]);
            if (!$consulta->fetchColumn()) {
                throw new InvalidArgumentException('No se encuentra el residente.');
            }
            if ($idContacto !== null) {
                $consulta = $this->db->prepare(
                    'SELECT id_contacto FROM contactos
                     WHERE id_contacto = :id_contacto AND id_residente = :id_residente'
                );
                $consulta->execute([':id_contacto' => $idContacto, ':id_residente' => $idResidente]);
                if (!$consulta->fetchColumn()) {
                    throw new InvalidArgumentException('No se encuentra el contacto del residente.');
                }
            }
            $principal = !empty($datos['contacto_principal']);
            if ($principal) {
                $consulta = $this->db->prepare(
                    'UPDATE contactos SET contacto_principal = 0 WHERE id_residente = :id_residente'
                );
                $consulta->execute([':id_residente' => $idResidente]);
            }
            $parametros = [
                ':id_residente' => $idResidente,
                ':nombre' => $nombre,
                ':apellidos' => trim((string) ($datos['apellidos'] ?? '')) ?: null,
                ':parentesco' => trim((string) ($datos['parentesco'] ?? '')) ?: null,
                ':telefono' => trim((string) ($datos['telefono'] ?? '')) ?: null,
                ':email' => trim((string) ($datos['email'] ?? '')) ?: null,
                ':principal' => $principal ? 1 : 0
            ];
            if ($idContacto !== null) {
                $sql = 'UPDATE contactos SET nombre=:nombre, apellidos=:apellidos, parentesco=:parentesco,
                        telefono=:telefono, email=:email, contacto_principal=:principal
                        WHERE id_contacto=:id_contacto AND id_residente=:id_residente';
                $parametros[':id_contacto'] = $idContacto;
                $consulta = $this->db->prepare($sql);
                $consulta->execute($parametros);
                $id = $idContacto;
                $accion = 'UPDATE';
            } else {
                $sql = 'INSERT INTO contactos
                        (id_residente, nombre, apellidos, parentesco, telefono, email, contacto_principal)
                        VALUES (:id_residente, :nombre, :apellidos, :parentesco, :telefono, :email, :principal)';
                $consulta = $this->db->prepare($sql);
                $consulta->execute($parametros);
                $id = (int) $this->db->lastInsertId();
                $accion = 'INSERT';
            }
            $this->registrarAuditoria($accion, 'contactos', $id, 'Datos de contacto del residente actualizados.');
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function eliminarContacto(int $idContacto, int $idResidente): bool
    {
        $consulta = $this->db->prepare(
            'DELETE FROM contactos WHERE id_contacto = :id_contacto AND id_residente = :id_residente'
        );
        $consulta->execute([':id_contacto' => $idContacto, ':id_residente' => $idResidente]);
        $eliminado = $consulta->rowCount() > 0;
        if ($eliminado) {
            $this->registrarAuditoria('DELETE', 'contactos', $idContacto, 'Contacto del residente eliminado.');
        }
        return $eliminado;
    }

    public function guardarDatosAdministrativos(int $idResidente, array $datos): void
    {
        $consulta = $this->db->prepare(
            'SELECT id_datos FROM datos_administrativos WHERE id_residente = :id LIMIT 1'
        );
        $consulta->execute([':id' => $idResidente]);
        $id = $consulta->fetchColumn();
        $parametros = [
            ':numero_expediente' => trim((string) ($datos['numero_expediente'] ?? '')) ?: null,
            ':fecha_alta' => trim((string) ($datos['fecha_alta'] ?? '')) ?: null,
            ':tipo_ingreso' => trim((string) ($datos['tipo_ingreso'] ?? '')) ?: null,
            ':entidad_responsable' => trim((string) ($datos['entidad_responsable'] ?? '')) ?: null,
            ':observaciones' => trim((string) ($datos['observaciones'] ?? '')) ?: null
        ];
        if ($id) {
            $parametros[':id'] = $id;
            $consulta = $this->db->prepare(
                'UPDATE datos_administrativos SET numero_expediente=:numero_expediente,
                 fecha_alta=:fecha_alta, tipo_ingreso=:tipo_ingreso,
                 entidad_responsable=:entidad_responsable, observaciones=:observaciones
                 WHERE id_datos=:id'
            );
            $consulta->execute($parametros);
            $this->registrarAuditoria('UPDATE', 'datos_administrativos', (int) $id, 'Datos administrativos actualizados.');
            return;
        }
        $parametros[':id_residente'] = $idResidente;
        $consulta = $this->db->prepare(
            'INSERT INTO datos_administrativos
             (id_residente, numero_expediente, fecha_alta, tipo_ingreso, entidad_responsable, observaciones)
             VALUES (:id_residente, :numero_expediente, :fecha_alta, :tipo_ingreso, :entidad_responsable, :observaciones)'
        );
        $consulta->execute($parametros);
        $this->registrarAuditoria('INSERT', 'datos_administrativos', (int) $this->db->lastInsertId(), 'Datos administrativos registrados.');
    }

    public function asignarHabitacion(int $idResidente, int $idHabitacion, string $fecha, string $observaciones = ''): void
    {
        $this->db->beginTransaction();
        try {
            $consulta = $this->db->prepare(
                'SELECT id_residente FROM residentes WHERE id_residente = :id FOR UPDATE'
            );
            $consulta->execute([':id' => $idResidente]);
            if (!$consulta->fetch()) {
                throw new InvalidArgumentException('No se encuentra el residente.');
            }

            $consulta = $this->db->prepare(
                'SELECT capacidad, estado FROM habitaciones WHERE id_habitacion = :id FOR UPDATE'
            );
            $consulta->execute([':id' => $idHabitacion]);
            $habitacion = $consulta->fetch();
            if (!$habitacion || $habitacion['estado'] === 'Mantenimiento') {
                throw new InvalidArgumentException('La habitación no está disponible.');
            }

            $consulta = $this->db->prepare(
                'SELECT id_estancia, id_habitacion, fecha_entrada
                 FROM estancias
                 WHERE id_residente = :id_residente AND fecha_salida IS NULL
                 FOR UPDATE'
            );
            $consulta->execute([':id_residente' => $idResidente]);
            $actual = $consulta->fetch();
            if ($actual && (int) $actual['id_habitacion'] === $idHabitacion) {
                throw new InvalidArgumentException('El residente ya ocupa esa habitación.');
            }
            if ($actual && $fecha < $actual['fecha_entrada']) {
                throw new InvalidArgumentException('La fecha del traslado no puede preceder a la estancia actual.');
            }

            $consulta = $this->db->prepare(
                'SELECT COUNT(*) FROM estancias
                 WHERE id_habitacion = :id_habitacion AND fecha_salida IS NULL
                   AND id_residente <> :id_residente'
            );
            $consulta->execute([
                ':id_habitacion' => $idHabitacion,
                ':id_residente' => $idResidente
            ]);
            if ((int) $consulta->fetchColumn() >= (int) $habitacion['capacidad']) {
                throw new InvalidArgumentException('La habitación ha alcanzado su capacidad.');
            }

            if ($actual) {
                $consulta = $this->db->prepare(
                    'UPDATE estancias SET fecha_salida = :fecha_salida
                     WHERE id_estancia = :id_estancia'
                );
                $consulta->execute([
                    ':fecha_salida' => $fecha,
                    ':id_estancia' => $actual['id_estancia']
                ]);
            }

            $consulta = $this->db->prepare(
                'INSERT INTO estancias
                 (id_residente, id_habitacion, fecha_entrada, fecha_salida, observaciones)
                 VALUES (:id_residente, :id_habitacion, :fecha_entrada, NULL, :observaciones)'
            );
            $consulta->execute([
                ':id_residente' => $idResidente,
                ':id_habitacion' => $idHabitacion,
                ':fecha_entrada' => $fecha,
                ':observaciones' => trim($observaciones) !== '' ? trim($observaciones) : null
            ]);
            $this->registrarAuditoria('UPDATE', 'estancias', (int) $this->db->lastInsertId(), 'Asignación o traslado de habitación.');
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function guardarPreferencia(int $idResidente, array $datos, ?int $idPreferencia = null): int
    {
        $categoria = trim((string) ($datos['categoria'] ?? ''));
        $descripcion = trim((string) ($datos['descripcion'] ?? ''));
        if ($categoria === '' || $descripcion === '') {
            throw new InvalidArgumentException('La categoría y la descripción son obligatorias.');
        }

        if ($idPreferencia !== null) {
            $consulta = $this->db->prepare(
                'UPDATE preferencias
                 SET categoria = :categoria, descripcion = :descripcion, observaciones = :observaciones
                 WHERE id_preferencia = :id_preferencia AND id_residente = :id_residente'
            );
            $consulta->execute([
                ':categoria' => $categoria,
                ':descripcion' => $descripcion,
                ':observaciones' => trim((string) ($datos['observaciones'] ?? '')) ?: null,
                ':id_preferencia' => $idPreferencia,
                ':id_residente' => $idResidente
            ]);
            if ($consulta->rowCount() === 0) {
                $consulta = $this->db->prepare(
                    'SELECT 1 FROM preferencias
                     WHERE id_preferencia = :id_preferencia AND id_residente = :id_residente'
                );
                $consulta->execute([
                    ':id_preferencia' => $idPreferencia,
                    ':id_residente' => $idResidente
                ]);
                if (!$consulta->fetchColumn()) {
                    throw new InvalidArgumentException('No se encuentra la preferencia del residente.');
                }
            }
            $id = $idPreferencia;
            $accion = 'UPDATE';
        } else {
            $consulta = $this->db->prepare(
                'INSERT INTO preferencias (id_residente, categoria, descripcion, observaciones)
                 VALUES (:id_residente, :categoria, :descripcion, :observaciones)'
            );
            $consulta->execute([
                ':id_residente' => $idResidente,
                ':categoria' => $categoria,
                ':descripcion' => $descripcion,
                ':observaciones' => trim((string) ($datos['observaciones'] ?? '')) ?: null
            ]);
            $id = (int) $this->db->lastInsertId();
            $accion = 'INSERT';
        }

        $this->registrarAuditoria($accion, 'preferencias', $id, 'Actualización de preferencias del residente.');
        return $id;
    }

    public function eliminarPreferencia(int $idPreferencia, int $idResidente): bool
    {
        $consulta = $this->db->prepare(
            'DELETE FROM preferencias
             WHERE id_preferencia = :id_preferencia AND id_residente = :id_residente'
        );
        $consulta->execute([
            ':id_preferencia' => $idPreferencia,
            ':id_residente' => $idResidente
        ]);
        if ($consulta->rowCount() > 0) {
            $this->registrarAuditoria('DELETE', 'preferencias', $idPreferencia, 'Eliminación de preferencia del residente.');
        }
        return $consulta->rowCount() > 0;
    }

    public function registrarBaja(int $idResidente, string $fecha): void
    {
        $this->db->beginTransaction();
        try {
            $consulta = $this->db->prepare(
                'SELECT estado, fecha_baja FROM residentes WHERE id_residente = :id FOR UPDATE'
            );
            $consulta->execute([':id' => $idResidente]);
            $residente = $consulta->fetch();
            if (!$residente) {
                throw new InvalidArgumentException('No se encuentra el residente.');
            }

            $consulta = $this->db->prepare(
                'SELECT fecha_entrada FROM estancias
                 WHERE id_residente = :id AND fecha_salida IS NULL
                 FOR UPDATE'
            );
            $consulta->execute([':id' => $idResidente]);
            $estancia = $consulta->fetch();
            if ($estancia && $fecha < $estancia['fecha_entrada']) {
                throw new InvalidArgumentException('La fecha de baja no puede preceder a la estancia actual.');
            }

            $consulta = $this->db->prepare(
                "UPDATE residentes SET estado = 'Baja', fecha_baja = :fecha
                 WHERE id_residente = :id AND (estado <> 'Baja' OR fecha_baja <> :fecha_comprobacion
                                               OR fecha_baja IS NULL)"
            );
            $consulta->execute([
                ':fecha' => $fecha,
                ':id' => $idResidente,
                ':fecha_comprobacion' => $fecha
            ]);
            $consulta = $this->db->prepare(
                'UPDATE estancias SET fecha_salida = :fecha
                 WHERE id_residente = :id AND fecha_salida IS NULL'
            );
            $consulta->execute([':fecha' => $fecha, ':id' => $idResidente]);
            if ($residente['estado'] !== 'Baja' || $residente['fecha_baja'] !== $fecha) {
                $this->registrarAuditoria('UPDATE', 'residentes', $idResidente, 'Baja administrativa del residente.');
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function obtenerFotoPerfil(int $id): ?string
    {
        $consulta = $this->db->prepare('SELECT foto_perfil FROM residentes WHERE id_residente = :id');
        $consulta->execute([':id' => $id]);
        $foto = $consulta->fetchColumn();
        return is_string($foto) && $foto !== '' ? $foto : null;
    }

    public function guardar(array $datos, ?int $id = null): int
    {
        if ($id !== null) {
            $consulta = $this->db->prepare(
                'SELECT nombre, apellidos, dni, fecha_nacimiento, direccion, telefono, fecha_ingreso,
                        estado, fecha_baja, foto_perfil
                 FROM residentes WHERE id_residente = :id'
            );
            $consulta->execute([':id' => $id]);
            $actual = $consulta->fetch();
            if (!$actual) {
                throw new RuntimeException('No se encuentra el residente.');
            }
            $datos['estado'] ??= $actual['estado'];
            $datos['fecha_baja'] ??= $actual['fecha_baja'];
        }
        $parametros = [
            ':nombre' => trim($datos['nombre']),
            ':apellidos' => trim($datos['apellidos']),
            ':dni' => $datos['dni'] ?: null,
            ':fecha_nacimiento' => $datos['fecha_nacimiento'] ?: null,
            ':direccion' => $datos['direccion'] ?: null,
            ':telefono' => $datos['telefono'] ?: null,
            ':fecha_ingreso' => $datos['fecha_ingreso'],
            ':fecha_baja' => $datos['fecha_baja'] ?: null,
            ':estado' => $datos['estado'] ?? 'Activo',
            ':foto_perfil' => $datos['foto_perfil'] ?? null
        ];

        if ($id) {
            $sql = 'UPDATE residentes SET nombre=:nombre, apellidos=:apellidos, dni=:dni, fecha_nacimiento=:fecha_nacimiento, direccion=:direccion, telefono=:telefono, fecha_ingreso=:fecha_ingreso, fecha_baja=:fecha_baja, estado=:estado';
            if ($parametros[':foto_perfil'] !== null) {
                $sql .= ', foto_perfil=:foto_perfil';
            } else {
                unset($parametros[':foto_perfil']);
            }
            $sql .= ' WHERE id_residente=:id';
            $parametros[':id'] = $id;
            $consulta = $this->db->prepare($sql);
            $consulta->execute($parametros);
            $etiquetas = [
                'nombre' => 'nombre',
                'apellidos' => 'apellidos',
                'dni' => 'documento',
                'fecha_nacimiento' => 'fecha de nacimiento',
                'direccion' => 'dirección',
                'telefono' => 'teléfono',
                'fecha_ingreso' => 'fecha de ingreso',
                'foto_perfil' => 'foto de perfil'
            ];
            $cambios = [];
            foreach ($etiquetas as $campo => $etiqueta) {
                $nuevo = $campo === 'foto_perfil' ? $parametros[':foto_perfil'] ?? $actual[$campo] : $parametros[':' . $campo];
                if ((string) ($actual[$campo] ?? '') !== (string) ($nuevo ?? '')) {
                    $cambios[] = $etiqueta;
                }
            }
            $this->registrarAuditoria(
                'UPDATE',
                'residentes',
                $id,
                $cambios ? 'Campos modificados: ' . implode(', ', $cambios) . '.' : 'No se detectaron cambios en la ficha.'
            );
            return $id;
        }

        $sql = 'INSERT INTO residentes (nombre, apellidos, dni, fecha_nacimiento, direccion, telefono, fecha_ingreso, fecha_baja, estado, foto_perfil) VALUES (:nombre, :apellidos, :dni, :fecha_nacimiento, :direccion, :telefono, :fecha_ingreso, :fecha_baja, :estado, :foto_perfil)';
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        $idGuardado = (int) $this->db->lastInsertId();
        $this->registrarAuditoria('INSERT', 'residentes', $idGuardado, 'Alta de residente.');
        return $idGuardado;
    }

    public function eliminar(int $id): int
    {
        $consulta = $this->db->prepare(
            "UPDATE residentes SET estado = 'Baja', fecha_baja = COALESCE(fecha_baja, CURDATE())
             WHERE id_residente = :id AND estado <> 'Baja'"
        );
        $consulta->execute([':id' => $id]);
        if ($consulta->rowCount() > 0) {
            $this->registrarAuditoria('UPDATE', 'residentes', $id, 'Baja del residente; se conserva el historial.');
        }
        return $consulta->rowCount();
    }
}
