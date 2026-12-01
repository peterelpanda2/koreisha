<?php

require_once __DIR__ . '/../model/Usuario.php';
require_once __DIR__ . '/../config/session.php';

class AuthController
{
    private Usuario $usuario;

    public function __construct(PDO $db)
    {
        $this->usuario = new Usuario($db);

        iniciarSesionSegura();
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            header('Allow: POST');
            $this->responder([
                'success' => false,
                'message' => 'El inicio de sesión requiere POST.'
            ], 405);
            return;
        }

        $datos = $this->datosSolicitud();
        $nombreUsuario = trim((string) ($datos['nombre_usuario'] ?? $datos['nombre'] ?? ''));
        $password = (string) ($datos['password'] ?? $datos['contraseña'] ?? $datos['contrasena'] ?? '');

        if ($nombreUsuario === '' || $password === '') {
            $this->responder(['success' => false, 'message' => 'Usuario y contraseña obligatorios.'], 422);
            return;
        }

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $bloqueo = $this->usuario->segundosBloqueoLogin($nombreUsuario, $ip);
        if ($bloqueo > 0) {
            header('Retry-After: ' . $bloqueo);
            $this->responder(['success' => false, 'message' => 'Demasiados intentos. Espera antes de volver a intentarlo.'], 429);
            return;
        }

        $usuario = $this->usuario->buscarPorNombre($nombreUsuario);

        if (!$usuario || $usuario['estado'] !== 'Activo' || !password_verify($password, $usuario['password_hash'])) {
            $bloqueo = $this->usuario->registrarIntentoLogin($nombreUsuario, $ip);
            if ($bloqueo > 0) {
                header('Retry-After: ' . $bloqueo);
                $this->responder(['success' => false, 'message' => 'Demasiados intentos. Espera antes de volver a intentarlo.'], 429);
                return;
            }
            $this->responder(['success' => false, 'message' => 'Credenciales incorrectas.'], 401);
            return;
        }

        $this->usuario->limpiarIntentosLogin($nombreUsuario, $ip);
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int) $usuario['id_usuario'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $this->usuario->actualizarUltimoAcceso((int) $usuario['id_usuario']);
        $this->usuario->registrarInicioSesion((int) $usuario['id_usuario']);
        $perfil = $this->usuario->obtenerPerfilCabecera((int) $usuario['id_usuario']);
        if ($perfil !== null) {
            $_SESSION['usuario_nombre'] = $perfil['nombre_usuario'];
            $_SESSION['usuario_rol'] = $perfil['roles'];
            $_SESSION['usuario_foto'] = $perfil['foto_perfil'];
        }

        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->responder([
                'success' => true,
                'message' => 'Sesión iniciada.',
                'usuario_id' => (int) $usuario['id_usuario'],
                'csrf_token' => (string) $_SESSION['csrf_token']
            ]);
        } else {
            header('Location: index.php?action=inicio');
            exit;
        }
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $parametros = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $parametros['path'], $parametros['domain'], $parametros['secure'], $parametros['httponly']);
        }

        session_destroy();
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->responder(['success' => true, 'message' => 'Sesión cerrada.']);
        } else {
            header('Location: index.php?action=login');
            exit;
        }
    }

    private function datosSolicitud(): array
    {
        $datos = json_decode(file_get_contents('php://input'), true);
        return is_array($datos) ? $datos : $_POST;
    }

    private function responder(array $datos, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    }
}
