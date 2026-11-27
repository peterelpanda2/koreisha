<?php

require_once __DIR__ . '/../model/Alerta.php';

class AlertaController
{
    private Alerta $alerta;

    public function __construct(PDO $db)
    {
        $this->alerta = new Alerta($db);
    }

    public function index(): void
    {
        $this->alerta->sincronizarTareasPendientes();
        $alertas = $this->alerta->obtenerTodas();
        $this->responder(['success' => true, 'alertas' => $alertas]);
    }

    public function resumen(): void
    {
        $this->alerta->sincronizarTareasPendientes();
        $this->responder(['success' => true] + $this->alerta->obtenerResumenTareas());
    }

    public function marcar(): void
    {
        $datos = $this->datosSolicitud();
        $id = filter_var($datos['id_alerta'] ?? null, FILTER_VALIDATE_INT);
        $estado = (string) ($datos['estado'] ?? '');
        if (!$id) {
            $this->responder(['success' => false, 'message' => 'Alerta inválida.'], 422);
            return;
        }

        try {
            $actualizada = $this->alerta->marcar((int) $id, $estado);
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->responder([
                    'success' => $actualizada,
                    'message' => $actualizada ? 'Estado de alerta actualizado.' : 'La alerta no fue modificada.'
                ], $actualizada ? 200 : 404);
            } else {
                header('Location: index.php?action=alertas');
                exit;
            }
        } catch (InvalidArgumentException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    private function datosSolicitud(): array
    {
        $datos = json_decode(file_get_contents('php://input'), true);
        $datos = is_array($datos) ? $datos : $_POST;
        $id = filter_var($_GET['api_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            $datos['id_alerta'] ??= $id;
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
