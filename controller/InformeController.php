<?php

require_once __DIR__ . '/../model/Informe.php';

class InformeController
{
    private PDO $db;
    private Informe $informe;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->informe = new Informe($db);
    }

    public function index(): void
    {
        $informes = $this->informe->obtenerTodos();
        unset($_SESSION['mensaje_informe']);
        $this->responder(['success' => true, 'informes' => $informes]);
    }

    public function generar(): void
    {
        $datos = $this->datosSolicitud();
        $usuarioId = (int) ($_SESSION['usuario_id'] ?? 0);

        if ($usuarioId <= 0) {
            $this->responder(['success' => false, 'message' => 'Sesión inválida.'], 401);
            return;
        }
        if (mb_strtolower(trim((string) ($datos['tipo'] ?? ''))) === 'informe de medicación'
            && !$this->puedeConsultarSanitario($usuarioId)) {
            $this->responder(['success' => false, 'message' => 'No tienes permiso para consultar información sanitaria.'], 403);
            return;
        }

        try {
            $resultado = $this->informe->crear($usuarioId, $datos);

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->responder([
                    'success' => true,
                    'message' => 'Informe generado y guardado.',
                    'id_informe' => $resultado['id_informe'],
                    'formato' => $resultado['formato'],
                    'bytes' => $resultado['bytes'],
                    'descarga' => 'index.php?action=descargar_informe&id=' . $resultado['id_informe']
                ]);
            } else {
                header('Location: index.php?action=descargar_informe&id=' . $resultado['id_informe']);
                exit;
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
            } else {
                $_SESSION['mensaje_informe'] = $e->getMessage();
                header('Location: index.php?action=informes');
                exit;
            }
        } catch (Throwable $e) {
            error_log('Error al generar informe: ' . $e->getMessage());
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->responder(['success' => false, 'message' => 'No se pudo generar el archivo del informe.'], 500);
            } else {
                $_SESSION['mensaje_informe'] = 'No se pudo generar el informe. Revisa el log del servidor.';
                header('Location: index.php?action=informes');
                exit;
            }
        }
    }

    public function descargar(): void
    {
        $idInforme = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$idInforme) {
            $this->responder(['success' => false, 'message' => 'Identificador de informe inválido.'], 404);
            return;
        }

        $archivo = $this->informe->obtenerArchivo((int) $idInforme);
        if ($archivo !== null && mb_strtolower((string) $archivo['tipo']) === 'informe de medicación'
            && !$this->puedeConsultarSanitario((int) ($_SESSION['usuario_id'] ?? 0))) {
            $this->responder(['success' => false, 'message' => 'No tienes permiso para consultar información sanitaria.'], 403);
            return;
        }
        if ($archivo === null || !is_file($archivo['ruta']) || !is_readable($archivo['ruta'])) {
            $this->responder(['success' => false, 'message' => 'No se encuentra el archivo del informe.'], 404);
            return;
        }

        header('Content-Type: ' . $archivo['mime']);
        header('Content-Length: ' . filesize($archivo['ruta']));
        header('Content-Disposition: attachment; filename="' . $archivo['nombre'] . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($archivo['ruta']);
    }

    private function datosSolicitud(): array
    {
        $datos = json_decode(file_get_contents('php://input'), true);
        return is_array($datos) ? $datos : $_POST;
    }

    private function puedeConsultarSanitario(int $usuarioId): bool
    {
        $consulta = $this->db->prepare(
            'SELECT COUNT(*)
             FROM usuario_rol ur
             INNER JOIN rol_permiso rp ON rp.id_rol = ur.id_rol
             INNER JOIN permisos p ON p.id_permiso = rp.id_permiso
             WHERE ur.id_usuario = :usuario AND p.nombre = :permiso'
        );
        $consulta->execute([':usuario' => $usuarioId, ':permiso' => 'sanitario.consultar']);
        return (int) $consulta->fetchColumn() > 0;
    }

    private function responder(array $datos, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    }
}
