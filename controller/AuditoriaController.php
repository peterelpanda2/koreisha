<?php

require_once __DIR__ . '/../model/Auditoria.php';

class AuditoriaController
{
    private Auditoria $auditoria;

    public function __construct(PDO $db)
    {
        $this->auditoria = new Auditoria($db);
    }

    public function index(): void
    {
        $registros = $this->auditoria->obtenerTodas();
        $this->responder(['success' => true, 'registros' => $registros]);
    }

    private function responder(array $datos, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    }
}
