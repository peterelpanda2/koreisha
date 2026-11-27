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
        $consulta = $this->db->query('SELECT u.id_usuario, u.id_empleado, u.nombre_usuario, u.email, u.estado, u.ultimo_acceso, u.foto_perfil, GROUP_CONCAT(r.nombre SEPARATOR ", ") AS roles FROM usuarios u LEFT JOIN usuario_rol ur ON ur.id_usuario = u.id_usuario LEFT JOIN roles r ON r.id_rol = ur.id_rol GROUP BY u.id_usuario, u.id_empleado, u.nombre_usuario, u.email, u.estado, u.ultimo_acceso, u.foto_perfil ORDER BY u.nombre_usuario');
        return $consulta->fetchAll();
    }

    public function obtenerFotoPerfil(int $id): ?string
    {
        $consulta = $this->db->prepare('SELECT foto_perfil FROM usuarios WHERE id_usuario = :id');
        $consulta->execute([':id' => $id]);
        $foto = $consulta->fetchColumn();
        return is_string($foto) && $foto !== '' ? $foto : null;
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
        if ($idUsuario) {
            $sql = 'UPDATE usuarios SET nombre_usuario = :nombre_usuario, email = :email, id_empleado = :id_empleado, estado = :estado';
            $parametros = [':nombre_usuario' => $datos['nombre_usuario'], ':email' => $datos['email'], ':id_empleado' => $datos['id_empleado'] ?: null, ':estado' => $datos['estado'] ?? 'Activo', ':id_usuario' => $idUsuario];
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
            $consulta->execute([':id_empleado' => $datos['id_empleado'] ?: null, ':nombre_usuario' => $datos['nombre_usuario'], ':email' => $datos['email'], ':password_hash' => password_hash($datos['password'], PASSWORD_DEFAULT), ':estado' => $datos['estado'] ?? 'Activo', ':foto_perfil' => $datos['foto_perfil'] ?? null]);
            $idUsuario = (int) $this->db->lastInsertId();
        }

        if (isset($datos['id_roles']) && is_array($datos['id_roles'])) {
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

        $this->registrarAuditoria(
            $idUsuario && isset($datos['id_roles']) ? 'UPDATE' : 'INSERT',
            'usuarios',
            (int) $idUsuario,
            'Creación o actualización de cuenta y perfiles.'
        );

        return (int) $idUsuario;
    }
}
