<?php

require_once __DIR__ . '/BaseModel.php';

class Usuario extends BaseModel
{
    public function buscarPorNombre(string $nombre): ?array
    {
        $consulta = $this->db->prepare('SELECT id_usuario, password_hash, estado FROM usuarios WHERE nombre_usuario = :nombre LIMIT 1');
        $consulta->execute([':nombre' => $nombre]);
        $usuario = $consulta->fetch();
        return $usuario ?: null;
    }

    public function segundosBloqueoLogin(string $nombre, string $ip): int
    {
        $consulta = $this->db->prepare(
            'SELECT GREATEST(TIMESTAMPDIFF(SECOND, NOW(), bloqueado_hasta), 0)
             FROM intentos_login WHERE clave_hash = :clave'
        );
        $consulta->execute([':clave' => $this->claveIntentosLogin($nombre, $ip)]);
        return (int) $consulta->fetchColumn();
    }

    public function registrarIntentoLogin(string $nombre, string $ip): int
    {
        $clave = $this->claveIntentosLogin($nombre, $ip);
        $this->db->beginTransaction();
        try {
            $this->db->exec(
                'DELETE FROM intentos_login WHERE ventana_inicio < DATE_SUB(NOW(), INTERVAL 1 DAY)'
            );
            $insertar = $this->db->prepare(
                'INSERT IGNORE INTO intentos_login (clave_hash, intentos, ventana_inicio)
                 VALUES (:clave, 0, NOW())'
            );
            $insertar->execute([':clave' => $clave]);
            $consulta = $this->db->prepare(
                'SELECT intentos,
                        ventana_inicio <= DATE_SUB(NOW(), INTERVAL 15 MINUTE) AS ventana_vencida,
                        GREATEST(TIMESTAMPDIFF(SECOND, NOW(), bloqueado_hasta), 0) AS bloqueo
                 FROM intentos_login WHERE clave_hash = :clave FOR UPDATE'
            );
            $consulta->execute([':clave' => $clave]);
            $actual = $consulta->fetch();
            if ((int) $actual['bloqueo'] > 0) {
                $this->db->commit();
                return (int) $actual['bloqueo'];
            }

            $actualizar = $this->db->prepare(
                'UPDATE intentos_login
                 SET intentos = IF(:vencida_intentos = 1, 1, intentos + 1),
                     bloqueado_hasta = IF(intentos >= 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), NULL),
                     ventana_inicio = IF(:vencida_ventana = 1, NOW(), ventana_inicio)
                 WHERE clave_hash = :clave'
            );
            $actualizar->execute([
                ':vencida_intentos' => (int) $actual['ventana_vencida'],
                ':vencida_ventana' => (int) $actual['ventana_vencida'],
                ':clave' => $clave
            ]);
            $this->db->commit();
            return $this->segundosBloqueoLogin($nombre, $ip);
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function limpiarIntentosLogin(string $nombre, string $ip): void
    {
        $consulta = $this->db->prepare('DELETE FROM intentos_login WHERE clave_hash = :clave');
        $consulta->execute([':clave' => $this->claveIntentosLogin($nombre, $ip)]);
    }

    public function registrarInicioSesion(int $idUsuario): void
    {
        $this->registrarAuditoria('LOGIN', 'usuarios', $idUsuario, 'Inicio de sesión correcto.');
    }

    public function actualizarUltimoAcceso(int $id): void
    {
        $consulta = $this->db->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = :id');
        $consulta->execute([':id' => $id]);
    }

    public function obtenerPerfilCabecera(int $id): ?array
    {
        $consulta = $this->db->prepare(
            'SELECT u.id_usuario, u.nombre_usuario, u.foto_perfil,
                    COALESCE(GROUP_CONCAT(DISTINCT r.nombre ORDER BY r.nombre SEPARATOR ", "), "Sin rol asignado") AS roles
             FROM usuarios u
             LEFT JOIN usuario_rol ur ON ur.id_usuario = u.id_usuario
             LEFT JOIN roles r ON r.id_rol = ur.id_rol
             WHERE u.id_usuario = :id_usuario
             GROUP BY u.id_usuario, u.nombre_usuario, u.foto_perfil
             LIMIT 1'
        );
        $consulta->execute([':id_usuario' => $id]);
        $perfil = $consulta->fetch();

        return $perfil ?: null;
    }

    public function obtenerTodos(): array
    {
        $consulta = $this->db->query(
            'SELECT u.id_usuario, u.id_empleado, u.nombre_usuario, u.email, u.estado,
                    u.ultimo_acceso, u.foto_perfil,
                    GROUP_CONCAT(DISTINCT r.nombre ORDER BY r.nombre SEPARATOR ", ") AS roles,
                    GROUP_CONCAT(DISTINCT ur.id_rol ORDER BY ur.id_rol SEPARATOR ",") AS id_roles
             FROM usuarios u
             LEFT JOIN usuario_rol ur ON ur.id_usuario = u.id_usuario
             LEFT JOIN roles r ON r.id_rol = ur.id_rol
             GROUP BY u.id_usuario, u.id_empleado, u.nombre_usuario, u.email, u.estado,
                      u.ultimo_acceso, u.foto_perfil
             ORDER BY u.nombre_usuario'
        );
        return $consulta->fetchAll();
    }

    public function obtenerRoles(): array
    {
        return $this->db->query('SELECT id_rol, nombre, descripcion FROM roles ORDER BY nombre')->fetchAll();
    }

    public function obtenerEmpleadosActivos(): array
    {
        return $this->db->query(
            "SELECT id_empleado, nombre, apellidos
             FROM empleados WHERE estado = 'Activo'
             ORDER BY apellidos, nombre"
        )->fetchAll();
    }

    public function obtenerFotoPerfil(int $id): ?string
    {
        $consulta = $this->db->prepare('SELECT foto_perfil FROM usuarios WHERE id_usuario = :id');
        $consulta->execute([':id' => $id]);
        $foto = $consulta->fetchColumn();
        return is_string($foto) && $foto !== '' ? $foto : null;
    }

    private function claveIntentosLogin(string $nombre, string $ip): string
    {
        return hash('sha256', mb_strtolower(trim($nombre), 'UTF-8') . "\0" . $ip);
    }

    public function desactivar(int $id): int
    {
        $consulta = $this->db->prepare(
            "UPDATE usuarios SET estado = 'Inactivo'
             WHERE id_usuario = :id AND estado = 'Activo'"
        );
        $consulta->execute([':id' => $id]);
        $afectados = $consulta->rowCount();
        if ($afectados > 0) {
            $this->registrarAuditoria('UPDATE', 'usuarios', $id, 'Desactivación de cuenta de usuario.');
        }
        return $afectados;
    }

    public function guardar(array $datos, ?int $idUsuario = null): int
    {
        $esActualizacion = $idUsuario !== null;
        $datosAnteriores = null;
        if ($esActualizacion) {
            $consultaAnterior = $this->db->prepare(
                'SELECT nombre_usuario, email, id_empleado, estado FROM usuarios WHERE id_usuario = :id'
            );
            $consultaAnterior->execute([':id' => $idUsuario]);
            $datosAnteriores = $consultaAnterior->fetch();
            if (!$datosAnteriores) {
                throw new RuntimeException('El usuario no existe.');
            }

            $sql = 'UPDATE usuarios SET nombre_usuario = :nombre_usuario, email = :email';
            $parametros = [
                ':nombre_usuario' => $datos['nombre_usuario'],
                ':email' => $datos['email'],
                ':id_usuario' => $idUsuario
            ];
            if (array_key_exists('id_empleado', $datos)) {
                $sql .= ', id_empleado = :id_empleado';
                $parametros[':id_empleado'] = !empty($datos['id_empleado']) ? $datos['id_empleado'] : null;
            }
            if (array_key_exists('estado', $datos)) {
                $sql .= ', estado = :estado';
                $parametros[':estado'] = $datos['estado'];
            }
            if (isset($datos['foto_perfil'])) {
                $sql .= ', foto_perfil = :foto_perfil';
                $parametros[':foto_perfil'] = $datos['foto_perfil'];
            }
            if (!empty($datos['password'])) {
                $sql .= ', password_hash = :password_hash';
                $parametros[':password_hash'] = password_hash($datos['password'], PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE id_usuario = :id_usuario';
            $consulta = $this->db->prepare($sql);
            $consulta->execute($parametros);
        } else {
            $consulta = $this->db->prepare('INSERT INTO usuarios (id_empleado, nombre_usuario, email, password_hash, estado, foto_perfil) VALUES (:id_empleado, :nombre_usuario, :email, :password_hash, :estado, :foto_perfil)');
            $consulta->execute([
                ':id_empleado' => !empty($datos['id_empleado']) ? $datos['id_empleado'] : null,
                ':nombre_usuario' => $datos['nombre_usuario'],
                ':email' => $datos['email'],
                ':password_hash' => password_hash($datos['password'], PASSWORD_DEFAULT),
                ':estado' => $datos['estado'] ?? 'Activo',
                ':foto_perfil' => $datos['foto_perfil'] ?? null
            ]);
            $idUsuario = (int) $this->db->lastInsertId();
        }

        if (array_key_exists('id_roles', $datos) && is_array($datos['id_roles'])) {
            $consulta = $this->db->prepare('DELETE FROM usuario_rol WHERE id_usuario = :id_usuario');
            $consulta->execute([':id_usuario' => $idUsuario]);
            $asignar = $this->db->prepare('INSERT INTO usuario_rol (id_usuario, id_rol) VALUES (:id_usuario, :id_rol)');
            foreach ($datos['id_roles'] as $idRol) {
                $idRol = filter_var($idRol, FILTER_VALIDATE_INT);
                if ($idRol) {
                    $asignar->execute([':id_usuario' => $idUsuario, ':id_rol' => $idRol]);
                }
            }
        }

        $cambios = [];
        if ($esActualizacion) {
            foreach ([
                'nombre_usuario' => 'nombre de usuario',
                'email' => 'email',
                'id_empleado' => 'empleado asociado',
                'estado' => 'estado'
            ] as $campo => $etiqueta) {
                if (array_key_exists($campo, $datos)
                    && (string) ($datosAnteriores[$campo] ?? '') !== (string) ($datos[$campo] ?? '')) {
                    $cambios[] = $etiqueta;
                }
            }
            if (!empty($datos['password'])) {
                $cambios[] = 'contraseña';
            }
            if (array_key_exists('foto_perfil', $datos)) {
                $cambios[] = 'foto de perfil';
            }
            if (array_key_exists('id_roles', $datos)) {
                $cambios[] = 'roles';
            }
            $descripcion = $cambios
                ? 'Campos modificados: ' . implode(', ', array_unique($cambios)) . '.'
                : 'No se detectaron cambios en la cuenta.';
        } else {
            $descripcion = 'Creación de cuenta de usuario.';
        }
        $this->registrarAuditoria(
            $esActualizacion ? 'UPDATE' : 'INSERT',
            'usuarios',
            (int) $idUsuario,
            $descripcion
        );

        return (int) $idUsuario;
    }
}
