<?php

require_once __DIR__ . '/../model/HistoriaSanitaria.php';

class SanitarioController
{
    private HistoriaSanitaria $historiaSanitaria;

    public function __construct(PDO $db)
    {
        $this->historiaSanitaria = new HistoriaSanitaria($db);
    }

    public function index(): void
    {
        $idResidente = filter_var($_GET['id_residente'] ?? null, FILTER_VALIDATE_INT);
        if (isset($_GET['id_residente']) && !$idResidente) {
            $this->responder(['success' => false, 'message' => 'Identificador de residente inválido.'], 422);
            return;
        }
        $this->historiaSanitaria->registrarConsulta((int) ($_SESSION['usuario_id'] ?? 0), $idResidente ?: null);
        $datos_sanitarios = $this->historiaSanitaria->obtenerTodas($idResidente ?: null);

        if (filter_var($_GET['api_id'] ?? null, FILTER_VALIDATE_INT)) {
            if ($datos_sanitarios === []) {
                $this->responder(['success' => false, 'message' => 'No se encuentra la historia sanitaria.'], 404);
                return;
            }
            $this->responder(['success' => true, 'historia_sanitaria' => $datos_sanitarios[0]]);
            return;
        }
        $this->responder(['success' => true, 'datos_sanitarios' => $datos_sanitarios]);
    }

    public function medicaciones(): void
    {
        $this->historiaSanitaria->registrarConsulta((int) ($_SESSION['usuario_id'] ?? 0), null, true);
        $this->responder(['success' => true, 'medicaciones' => $this->historiaSanitaria->obtenerMedicaciones()]);
    }

    public function guardarMedicacion(): void
    {
        $datos = $this->datosSolicitud();
        $idResidente = filter_var($datos['id_residente'] ?? null, FILTER_VALIDATE_INT);
        $nombre = trim((string) ($datos['nombre'] ?? ''));
        if (!$idResidente || $nombre === '') {
            $this->responder(['success' => false, 'message' => 'Residente y nombre del medicamento son obligatorios.'], 422);
            return;
        }
        try {
            $id = $this->historiaSanitaria->crearMedicacion((int) $idResidente, $datos);
            $this->responder(['success' => true, 'message' => 'Prescripción guardada.', 'id_medicacion' => $id]);
        } catch (InvalidArgumentException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function registrarAdministracion(): void
    {
        $datos = $this->datosSolicitud();
        $idMedicacion = filter_var($_GET['api_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$idMedicacion) {
            $this->responder(['success' => false, 'message' => 'Prescripción inválida.'], 422);
            return;
        }
        try {
            $id = $this->historiaSanitaria->registrarAdministracion(
                (int) $idMedicacion,
                $datos,
                (int) ($_SESSION['usuario_id'] ?? 0)
            );
            $this->responder(['success' => true, 'message' => 'Administración registrada.', 'id_administracion' => $id]);
        } catch (InvalidArgumentException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function guardar(): void
    {
        $datos = $this->datosSolicitud();
        $idResidente = filter_var($datos['id_residente'] ?? null, FILTER_VALIDATE_INT);

        if (!$idResidente) {
            $this->responder(['success' => false, 'message' => 'Identificador de residente inválido.'], 422);
            return;
        }

        try {
            $this->historiaSanitaria->guardar(
                (int) $idResidente,
                $datos,
                (int) ($_SESSION['usuario_id'] ?? 0)
            );
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->responder(['success' => true, 'message' => 'Datos sanitarios guardados.']);
            } else {
                header('Location: index.php?action=sanitario');
                exit;
            }
        } catch (InvalidArgumentException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (PDOException $e) {
            $this->responder(['success' => false, 'message' => 'No se pudo guardar la información sanitaria.'], 409);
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
