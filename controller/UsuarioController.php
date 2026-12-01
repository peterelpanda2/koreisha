<?php

require_once __DIR__ . '/../model/Usuario.php';
require_once __DIR__ . '/../model/PerfilFoto.php';

class UsuarioController
{
    private PDO $db;
    private Usuario $usuario;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->usuario = new Usuario($db);
    }

    public function index(): void
    {
        $usuarios = $this->usuario->obtenerTodos();
        $this->responder([
            'success' => true,
            'usuarios' => $usuarios,
            'roles' => $this->usuario->obtenerRoles(),
            'empleados' => $this->usuario->obtenerEmpleadosActivos()
        ]);
    }

    public function guardar(): void
    {
        $datos = $this->datosSolicitud();
        $idUsuario = array_key_exists('id_usuario', $datos)
            ? filter_var($datos['id_usuario'], FILTER_VALIDATE_INT)
            : null;
        if (array_key_exists('id_usuario', $datos) && !$idUsuario) {
            $this->responder(['success' => false, 'message' => 'Identificador de usuario inválido.'], 422);
            return;
        }
        $nombreUsuario = trim((string) ($datos['nombre_usuario'] ?? ''));
        $email = trim((string) ($datos['email'] ?? ''));

        if ($nombreUsuario === '' || $email === '') {
            $this->responder(['success' => false, 'message' => 'Nombre de usuario y email obligatorios.'], 422);
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->responder(['success' => false, 'message' => 'El email no tiene un formato válido.'], 422);
            return;
        }
        if (!$idUsuario && mb_strlen((string) ($datos['password'] ?? ''), 'UTF-8') < 8) {
            $this->responder(['success' => false, 'message' => 'La contraseña debe tener al menos 8 caracteres.'], 422);
            return;
        }

        if ($idUsuario && !empty($datos['password']) && mb_strlen((string) $datos['password'], 'UTF-8') < 8) {
            $this->responder(['success' => false, 'message' => 'La contraseña debe tener al menos 8 caracteres.'], 422);
            return;
        }

        if (!$idUsuario && empty($datos['password'])) {
            $this->responder(['success' => false, 'message' => 'La contraseña es obligatoria.'], 422);
            return;
        }
        if (isset($datos['estado']) && !in_array($datos['estado'], ['Activo', 'Inactivo'], true)) {
            $this->responder(['success' => false, 'message' => 'El estado de la cuenta no es válido.'], 422);
            return;
        }
        if (isset($datos['id_roles_present']) && !isset($datos['id_roles'])) {
            $datos['id_roles'] = [];
        }
        if (isset($datos['id_roles']) && (!is_array($datos['id_roles'])
            || array_filter($datos['id_roles'], static function ($role): bool {
                $idRol = filter_var($role, FILTER_VALIDATE_INT);
                return $idRol === false || $idRol < 1;
            }))) {
            $this->responder(['success' => false, 'message' => 'La selección de roles no es válida.'], 422);
            return;
        }

        $rutaFoto = null;
        $fotoAnterior = $idUsuario ? $this->usuario->obtenerFotoPerfil((int) $idUsuario) : null;

        try {
            $rutaFoto = PerfilFoto::guardar($_FILES['foto_perfil'] ?? [], 'usuarios');
            if ($rutaFoto !== null) {
                $datos['foto_perfil'] = $rutaFoto;
            }
            $this->db->beginTransaction();
            $datos['nombre_usuario'] = $nombreUsuario;
            $datos['email'] = $email;
            $idGuardado = $this->usuario->guardar($datos, $idUsuario ? (int) $idUsuario : null);
            $this->db->commit();
            if ($rutaFoto !== null && $fotoAnterior !== null) {
                PerfilFoto::eliminar($fotoAnterior);
            }
            if ($idGuardado === (int) ($_SESSION['usuario_id'] ?? 0)) {
                $perfil = $this->usuario->obtenerPerfilCabecera($idGuardado);
                if ($perfil !== null) {
                    $_SESSION['usuario_nombre'] = $perfil['nombre_usuario'];
                    $_SESSION['usuario_rol'] = $perfil['roles'];
                    $_SESSION['usuario_foto'] = $perfil['foto_perfil'];
                }
            }
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->responder(['success' => true, 'message' => 'Usuario guardado.', 'id_usuario' => $idGuardado]);
            } else {
                header('Location: index.php?action=usuarios');
                exit;
            }
        } catch (RuntimeException $e) {
            PerfilFoto::eliminar($rutaFoto);
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (PDOException $e) {
            PerfilFoto::eliminar($rutaFoto);
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->responder(['success' => false, 'message' => 'No se pudo guardar el usuario.'], 409);
        }
    }

    public function fotoPerfil(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(404);
            return;
        }

        PerfilFoto::enviar($this->usuario->obtenerFotoPerfil((int) $id));
    }

    public function desactivar(): void
    {
        $datos = $this->datosSolicitud();
        $idUsuario = filter_var($datos['id_usuario'] ?? null, FILTER_VALIDATE_INT);

        if (!$idUsuario) {
            $this->responder(['success' => false, 'message' => 'Identificador de usuario inválido.'], 422);
            return;
        }

        if ((int) $idUsuario === (int) ($_SESSION['usuario_id'] ?? 0)) {
            $this->responder(['success' => false, 'message' => 'No puedes desactivar tu propia cuenta.'], 422);
            return;
        }

        $desactivados = $this->usuario->desactivar((int) $idUsuario);
        if ($desactivados === 0) {
            $this->responder(['success' => false, 'message' => 'El usuario no existe o ya está inactivo.'], 404);
            return;
        }

        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->responder(['success' => true, 'message' => 'Usuario desactivado.']);
        } else {
            header('Location: index.php?action=usuarios');
            exit;
        }
    }

    private function datosSolicitud(): array
    {
        $datos = json_decode(file_get_contents('php://input'), true);
        $datos = is_array($datos) ? $datos : $_POST;
        $id = filter_var($_GET['api_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            $datos['id_usuario'] ??= $id;
        }
        return $datos;
    }

    private function responder(array $datos, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    }
}
