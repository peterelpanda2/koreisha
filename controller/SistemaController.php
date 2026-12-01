<?php

require_once __DIR__ . '/../model/CopiaSeguridad.php';

class SistemaController
{
    private CopiaSeguridad $copiaSeguridad;

    public function __construct(PDO $db)
    {
        $this->copiaSeguridad = new CopiaSeguridad($db);
    }

    public function index(): void
    {
        $copias = $this->copiaSeguridad->obtenerTodas();
        unset($_SESSION['mensaje_sistema']);
        $this->responder(['success' => true, 'copias' => $copias]);
    }

    public function crearCopia(): void
    {
        $datos = $this->datosSolicitud();
        $usuarioId = (int) ($_SESSION['usuario_id'] ?? 0);

        if ($usuarioId <= 0) {
            $this->responder(['success' => false, 'message' => 'Sesión inválida.'], 401);
            return;
        }

        try {
            $copia = $this->copiaSeguridad->crear($usuarioId, $datos);

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->responder([
                    'success' => true,
                    'message' => 'Copia de seguridad creada.',
                    'id_copia' => $copia['id_copia'],
                    'ubicacion' => $copia['ubicacion'],
                    'bytes' => $copia['bytes']
                ]);
            } else {
                $_SESSION['mensaje_sistema'] = 'Copia creada correctamente: ' . $copia['ubicacion'];
                header('Location: index.php?action=sistema');
                exit;
            }
        } catch (Throwable $e) {
            error_log('Error al crear copia de seguridad: ' . $e->getMessage());
            $mensajeError = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Error técnico al generar o registrar el archivo. Revisa el log del servidor.';

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->responder([
                    'success' => false,
                    'message' => 'No se pudo crear la copia de seguridad: ' . $mensajeError
                ], 500);
            } else {
                $_SESSION['mensaje_sistema'] = 'Error al crear la copia: ' . $mensajeError;
                header('Location: index.php?action=sistema');
                exit;
            }
        }
    }

    public function restaurarCopia(): void
    {
        $datos = $this->datosSolicitud();
        $idCopia = filter_var($datos['id_copia'] ?? null, FILTER_VALIDATE_INT);
        if (!$idCopia) {
            $this->responder(['success' => false, 'message' => 'Identificador de copia inválido.'], 422);
            return;
        }
        try {
            $this->copiaSeguridad->restaurar((int) $idCopia);
            $this->responder(['success' => true, 'message' => 'Copia restaurada. La base de datos refleja el estado de esa fecha.']);
        } catch (InvalidArgumentException $error) {
            $this->responder(['success' => false, 'message' => $error->getMessage()], 404);
        } catch (Throwable $error) {
            error_log('Error al restaurar copia de seguridad: ' . $error->getMessage());
            $this->responder(['success' => false, 'message' => 'No se pudo restaurar la copia: ' . $error->getMessage()], 500);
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
