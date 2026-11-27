<?php

require_once __DIR__ . '/../model/Tarea.php';
require_once __DIR__ . '/../model/Incidencia.php';
require_once __DIR__ . '/../model/Alerta.php';

class GestionController
{
    private Tarea $tarea;
    private Incidencia $incidencia;
    private Alerta $alerta;

    public function __construct(PDO $db)
    {
        $this->tarea = new Tarea($db);
        $this->incidencia = new Incidencia($db);
        $this->alerta = new Alerta($db);
    }

    public function index(): void
    {
        $tareas = $this->tarea->obtenerTodas();
        $incidencias = $this->incidencia->obtenerTodas();

        $coleccion = (string) ($_GET['api_collection'] ?? '');
        if ($coleccion === 'tareas') {
            $turno = trim((string) ($_GET['turno'] ?? ''));
            $estado = trim((string) ($_GET['estado'] ?? ''));
            if ($turno !== '') {
                $tareas = array_values(array_filter($tareas, static fn(array $tarea): bool => (string) ($tarea['turno'] ?? '') === $turno));
            }
            if ($estado !== '') {
                $tareas = array_values(array_filter($tareas, static fn(array $tarea): bool => (string) ($tarea['estado'] ?? '') === $estado));
            }
            $this->responder(['success' => true, 'tareas' => $tareas]);
            return;
        }
        if ($coleccion === 'incidencias') {
            $residente = filter_var($_GET['residente'] ?? null, FILTER_VALIDATE_INT);
            $desde = trim((string) ($_GET['desde'] ?? ''));
            $hasta = trim((string) ($_GET['hasta'] ?? ''));
            if ($residente) {
                $incidencias = array_values(array_filter($incidencias, static fn(array $incidencia): bool => (int) $incidencia['id_residente'] === (int) $residente));
            }
            if ($desde !== '') {
                $incidencias = array_values(array_filter($incidencias, static fn(array $incidencia): bool => (string) $incidencia['fecha'] >= $desde));
            }
            if ($hasta !== '') {
                $incidencias = array_values(array_filter($incidencias, static fn(array $incidencia): bool => substr((string) $incidencia['fecha'], 0, 10) <= $hasta));
            }
            $this->responder(['success' => true, 'incidencias' => $incidencias]);
            return;
        }
        $this->responder(['success' => true, 'tareas' => $tareas, 'incidencias' => $incidencias]);
    }

    public function guardarTarea(): void
    {
        $datos = $this->datosSolicitud();
        $idPlan = filter_var($datos['id_plan'] ?? null, FILTER_VALIDATE_INT);
        $descripcion = trim((string) ($datos['descripcion'] ?? ''));

        if (!$idPlan || $descripcion === '') {
            $this->responder(['success' => false, 'message' => 'Plan y descripción obligatorios.'], 422);
            return;
        }

        $datos['id_plan'] = $idPlan;
        $datos['descripcion'] = $descripcion;
        $idTarea = $this->tarea->crear($datos);
        $this->alerta->sincronizarTareasPendientes();

        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->responder(['success' => true, 'message' => 'Tarea creada.', 'id_tarea' => $idTarea]);
        } else {
            header('Location: index.php?action=gestion');
            exit;
        }
    }

    public function guardarIncidencia(): void
    {
        $datos = $this->datosSolicitud();
        $idResidente = filter_var($datos['id_residente'] ?? null, FILTER_VALIDATE_INT);
        $descripcion = trim((string) ($datos['descripcion'] ?? ''));

        if (!$idResidente || $descripcion === '') {
            $this->responder(['success' => false, 'message' => 'Residente y descripción obligatorios.'], 422);
            return;
        }

        $datos['id_residente'] = $idResidente;
        $datos['descripcion'] = $descripcion;
        $idIncidencia = $this->incidencia->crear($datos);
        $this->alerta->crearParaIncidencia(
            $idResidente,
            $idIncidencia,
            'Nueva incidencia registrada y pendiente de revisión.',
            $datos['gravedad'] === 'Alta' ? 'Alta' : 'Normal'
        );

        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->responder(['success' => true, 'message' => 'Incidencia creada.', 'id_incidencia' => $idIncidencia]);
        } else {
            header('Location: index.php?action=gestion');
            exit;
        }
    }

    public function cambiarEstadoTarea(): void
    {
        $datos = $this->datosSolicitud();
        $id = filter_var($datos['id_tarea'] ?? null, FILTER_VALIDATE_INT);
        $estado = (string) ($datos['estado'] ?? '');
        if (!$id) {
            $this->responder(['success' => false, 'message' => 'Tarea inválida.'], 422);
            return;
        }
        try {
            $actualizada = $this->tarea->cambiarEstado((int) $id, $estado);
            if ($actualizada) {
                $this->alerta->sincronizarTareasPendientes();
            }
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->responder(['success' => $actualizada, 'message' => 'Estado actualizado.']);
            } else {
                header('Location: index.php?action=gestion');
                exit;
            }
        } catch (InvalidArgumentException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function actualizarSeguimientoIncidencia(): void
    {
        $datos = $this->datosSolicitud();
        $id = filter_var($_GET['api_id'] ?? $datos['id_incidencia'] ?? null, FILTER_VALIDATE_INT);
        $estado = trim((string) ($datos['estado'] ?? ''));
        if (!$id) {
            $this->responder(['success' => false, 'message' => 'Incidencia inválida.'], 422);
            return;
        }
        try {
            $actualizada = $this->incidencia->actualizarSeguimiento(
                (int) $id,
                $estado,
                (string) ($datos['medidas_adoptadas'] ?? '')
            );
            $this->responder(
                ['success' => $actualizada, 'message' => $actualizada ? 'Seguimiento actualizado.' : 'No se encuentra la incidencia.'],
                $actualizada ? 200 : 404
            );
        } catch (InvalidArgumentException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function asignarTarea(): void
    {
        $datos = $this->datosSolicitud();
        $idTarea = filter_var($datos['id_tarea'] ?? null, FILTER_VALIDATE_INT);
        $idEmpleado = filter_var($datos['id_empleado'] ?? null, FILTER_VALIDATE_INT);
        if (!$idTarea || !$idEmpleado) {
            $this->responder(['success' => false, 'message' => 'Tarea y empleado obligatorios.'], 422);
            return;
        }
        $this->tarea->asignar((int) $idTarea, (int) $idEmpleado);
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->responder(['success' => true, 'message' => 'Tarea asignada.']);
        } else {
            header('Location: index.php?action=gestion');
            exit;
        }
    }

    private function datosSolicitud(): array
    {
        $datos = json_decode(file_get_contents('php://input'), true);
        $datos = is_array($datos) ? $datos : $_POST;
        $id = filter_var($_GET['api_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            $datos['id_tarea'] ??= $id;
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
