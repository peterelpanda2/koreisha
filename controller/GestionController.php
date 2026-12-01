<?php

require_once __DIR__ . '/../model/Tarea.php';
require_once __DIR__ . '/../model/Incidencia.php';
require_once __DIR__ . '/../model/Alerta.php';
require_once __DIR__ . '/../model/GestionCatalogo.php';

class GestionController
{
    private Tarea $tarea;
    private Incidencia $incidencia;
    private Alerta $alerta;
    private GestionCatalogo $catalogo;

    public function __construct(PDO $db)
    {
        $this->tarea = new Tarea($db);
        $this->incidencia = new Incidencia($db);
        $this->alerta = new Alerta($db);
        $this->catalogo = new GestionCatalogo($db);
    }

    public function index(): void
    {
        $coleccion = (string) ($_GET['api_collection'] ?? '');
        if ($coleccion === 'tareas') {
            $turno = trim((string) ($_GET['turno'] ?? ''));
            $estado = trim((string) ($_GET['estado'] ?? ''));
            if ($turno !== '' && !in_array($turno, ['Mañana', 'Tarde', 'Noche'], true)) {
                $this->responder(['success' => false, 'message' => 'El turno de búsqueda no es válido.'], 422);
                return;
            }
            if ($estado !== '' && !in_array($estado, ['Pendiente', 'En curso', 'Completada', 'Cancelada'], true)) {
                $this->responder(['success' => false, 'message' => 'El estado de búsqueda no es válido.'], 422);
                return;
            }
            $this->responder(['success' => true, 'tareas' => $this->tarea->obtenerTodas(['turno' => $turno, 'estado' => $estado])] + $this->obtenerCatalogo());
            return;
        }
        if ($coleccion === 'incidencias') {
            $residente = filter_var($_GET['residente'] ?? null, FILTER_VALIDATE_INT);
            $desde = trim((string) ($_GET['desde'] ?? ''));
            $hasta = trim((string) ($_GET['hasta'] ?? ''));
            $estado = trim((string) ($_GET['estado'] ?? ''));
            $gravedad = trim((string) ($_GET['gravedad'] ?? ''));
            if (isset($_GET['residente']) && $_GET['residente'] !== '' && !$residente) {
                $this->responder(['success' => false, 'message' => 'El residente de búsqueda no es válido.'], 422);
                return;
            }
            foreach (['desde' => $desde, 'hasta' => $hasta] as $nombre => $fecha) {
                if ($fecha !== '' && !self::fechaValida($fecha)) {
                    $this->responder(['success' => false, 'message' => 'El filtro de fecha no es válido.'], 422);
                    return;
                }
            }
            if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
                $this->responder(['success' => false, 'message' => 'La fecha inicial no puede ser posterior a la final.'], 422);
                return;
            }
            if ($estado !== '' && !in_array($estado, ['Pendiente', 'En seguimiento', 'Resuelta'], true)) {
                $this->responder(['success' => false, 'message' => 'El estado de búsqueda no es válido.'], 422);
                return;
            }
            if ($gravedad !== '' && !in_array($gravedad, ['Baja', 'Media', 'Alta'], true)) {
                $this->responder(['success' => false, 'message' => 'La gravedad de búsqueda no es válida.'], 422);
                return;
            }
            $this->responder([
                'success' => true,
                'incidencias' => $this->incidencia->obtenerTodas([
                    'residente' => $residente ?: '',
                    'desde' => $desde,
                    'hasta' => $hasta,
                    'estado' => $estado,
                    'gravedad' => $gravedad
                ])
            ] + $this->obtenerCatalogo());
            return;
        }
        $this->responder([
            'success' => true,
            'tareas' => $this->tarea->obtenerTodas(),
            'incidencias' => $this->incidencia->obtenerTodas()
        ] + $this->obtenerCatalogo());
    }

    public function guardarEmpleado(): void
    {
        $datos = $this->datosSolicitud();
        if (trim((string) ($datos['nombre'] ?? '')) === '' || trim((string) ($datos['apellidos'] ?? '')) === '') {
            $this->responder(['success' => false, 'message' => 'Nombre y apellidos del empleado son obligatorios.'], 422);
            return;
        }
        if (!empty($datos['email']) && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            $this->responder(['success' => false, 'message' => 'El email del empleado no es válido.'], 422);
            return;
        }
        try {
            $id = $this->catalogo->crearEmpleado($datos);
            $this->responder(['success' => true, 'message' => 'Empleado creado.', 'id_empleado' => $id]);
        } catch (PDOException $error) {
            if ((string) $error->getCode() === '23000') {
                $this->responder(['success' => false, 'message' => 'El DNI o email ya está asociado a otro empleado.'], 409);
                return;
            }
            throw $error;
        }
    }

    public function guardarPlan(): void
    {
        $datos = $this->datosSolicitud();
        $idResidente = filter_var($datos['id_residente'] ?? null, FILTER_VALIDATE_INT);
        if (!$idResidente) {
            $this->responder(['success' => false, 'message' => 'Selecciona un residente válido para el plan.'], 422);
            return;
        }
        $datos['id_residente'] = $idResidente;
        try {
            $id = $this->catalogo->crearPlan($datos);
            $this->responder(['success' => true, 'message' => 'Plan de cuidados creado.', 'id_plan' => $id]);
        } catch (InvalidArgumentException $error) {
            $this->responder(['success' => false, 'message' => $error->getMessage()], 422);
        }
    }

    private function obtenerCatalogo(): array
    {
        return [
            'planes' => $this->catalogo->obtenerPlanesActivos(),
            'empleados' => $this->catalogo->obtenerEmpleadosActivos(),
            'residentes_activos' => $this->catalogo->obtenerResidentesActivos()
        ];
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
        if (!$this->catalogo->planActivoExiste((int) $idPlan)) {
            $this->responder(['success' => false, 'message' => 'El plan seleccionado no existe o no está activo.'], 422);
            return;
        }

        $datos['id_plan'] = $idPlan;
        $datos['descripcion'] = $descripcion;
        try {
            $idTarea = $this->tarea->crear($datos);
        } catch (InvalidArgumentException $error) {
            $this->responder(['success' => false, 'message' => $error->getMessage()], 422);
            return;
        }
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
        try {
            $idIncidencia = $this->incidencia->crear($datos, (int) ($_SESSION['usuario_id'] ?? 0));
        } catch (InvalidArgumentException $error) {
            $this->responder(['success' => false, 'message' => $error->getMessage()], 422);
            return;
        }
        $this->alerta->crearParaIncidencia(
            $idResidente,
            $idIncidencia,
            'Nueva incidencia registrada y pendiente de revisión.',
            ($datos['gravedad'] ?? '') === 'Alta' ? 'Alta' : 'Normal'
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
        if (!$this->catalogo->empleadoActivoExiste((int) $idEmpleado)) {
            $this->responder(['success' => false, 'message' => 'El empleado seleccionado no existe o no está activo.'], 422);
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

    private static function fechaValida(string $fecha): bool
    {
        $valor = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $errores = DateTimeImmutable::getLastErrors();
        return $valor !== false
            && ($errores === false || ($errores['warning_count'] === 0 && $errores['error_count'] === 0))
            && $valor->format('Y-m-d') === $fecha;
    }
}
