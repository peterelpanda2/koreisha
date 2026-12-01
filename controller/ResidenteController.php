<?php

require_once __DIR__ . '/../model/Residente.php';
require_once __DIR__ . '/../model/PerfilFoto.php';

class ResidenteController
{
    private Residente $residente;

    public function __construct(PDO $db)
    {
        $this->residente = new Residente($db);
    }

    public function index(): void
    {
        $idDetalle = filter_var($_GET['api_id'] ?? null, FILTER_VALIDATE_INT);
        if ($idDetalle) {
            $ficha = $this->residente->obtenerFicha((int) $idDetalle);
            $this->responder(
                $ficha
                    ? ['success' => true, 'residente' => $ficha]
                    : ['success' => false, 'message' => 'No se encuentra el residente.'],
                $ficha ? 200 : 404
            );
            return;
        }

        $texto = trim((string) ($_GET['buscar'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $habitacion = filter_var($_GET['habitacion'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $residentes = $this->residente->buscar(
            $texto,
            in_array($estado, ['Activo', 'Baja'], true) ? $estado : '',
            $habitacion
        );

        $this->responder(['success' => true, 'residentes' => $residentes]);
    }

    public function habitaciones(): void
    {
        $this->responder(['success' => true, 'habitaciones' => $this->residente->obtenerHabitaciones()]);
    }

    public function asignarHabitacion(): void
    {
        $datos = $this->datosSolicitud();
        $idResidente = filter_var($_GET['api_id'] ?? $datos['id_residente'] ?? null, FILTER_VALIDATE_INT);
        $idHabitacion = filter_var($datos['id_habitacion'] ?? null, FILTER_VALIDATE_INT);
        $fecha = trim((string) ($datos['fecha_entrada'] ?? ''));
        if (!$idResidente || !$idHabitacion || !self::fechaValida($fecha)) {
            $this->responder(['success' => false, 'message' => 'Residente, habitación y fecha válida son obligatorios.'], 422);
            return;
        }

        try {
            $this->residente->asignarHabitacion(
                (int) $idResidente,
                (int) $idHabitacion,
                $fecha,
                (string) ($datos['observaciones'] ?? '')
            );
            $this->responder(['success' => true, 'message' => 'Habitación asignada y estancia anterior conservada.']);
        } catch (InvalidArgumentException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function guardarContacto(): void
    {
        $datos = $this->datosSolicitud();
        $esActualizacion = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST')) === 'PUT';
        $idContacto = $esActualizacion
            ? filter_var($_GET['api_contacto_id'] ?? null, FILTER_VALIDATE_INT)
            : null;
        $idResidente = filter_var(
            $esActualizacion ? ($datos['id_residente'] ?? null) : ($_GET['api_id'] ?? $datos['id_residente'] ?? null),
            FILTER_VALIDATE_INT
        );
        if (!$idResidente || ($esActualizacion && !$idContacto)) {
            $this->responder(['success' => false, 'message' => 'Identificadores de residente y contacto inválidos.'], 422);
            return;
        }
        try {
            $id = $this->residente->guardarContacto((int) $idResidente, $datos, $idContacto ? (int) $idContacto : null);
            $this->responder(['success' => true, 'message' => 'Contacto guardado.', 'id_contacto' => $id]);
        } catch (InvalidArgumentException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function eliminarContacto(): void
    {
        $datos = $this->datosSolicitud();
        $idContacto = filter_var($_GET['api_contacto_id'] ?? null, FILTER_VALIDATE_INT);
        $idResidente = filter_var($datos['id_residente'] ?? null, FILTER_VALIDATE_INT);
        if (!$idContacto || !$idResidente) {
            $this->responder(['success' => false, 'message' => 'Identificadores de contacto y residente obligatorios.'], 422);
            return;
        }
        $eliminado = $this->residente->eliminarContacto((int) $idContacto, (int) $idResidente);
        $this->responder(
            ['success' => $eliminado, 'message' => $eliminado ? 'Contacto eliminado.' : 'No se encuentra el contacto.'],
            $eliminado ? 200 : 404
        );
    }

    public function guardarDatosAdministrativos(): void
    {
        $datos = $this->datosSolicitud();
        $idResidente = filter_var($_GET['api_id'] ?? $datos['id_residente'] ?? null, FILTER_VALIDATE_INT);
        if (!$idResidente) {
            $this->responder(['success' => false, 'message' => 'Identificador de residente inválido.'], 422);
            return;
        }
        $this->residente->guardarDatosAdministrativos((int) $idResidente, $datos);
        $this->responder(['success' => true, 'message' => 'Datos administrativos guardados.']);
    }

    public function guardarPreferencia(): void
    {
        $datos = $this->datosSolicitud();
        $idPreferencia = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST')) === 'PUT'
            ? filter_var($_GET['api_id'] ?? null, FILTER_VALIDATE_INT)
            : null;
        $idResidente = filter_var(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST')) === 'PUT'
                ? ($datos['id_residente'] ?? null)
                : ($_GET['api_id'] ?? $datos['id_residente'] ?? null),
            FILTER_VALIDATE_INT
        );
        if (!$idResidente) {
            $this->responder(['success' => false, 'message' => 'Identificador de residente inválido.'], 422);
            return;
        }
        try {
            $id = $this->residente->guardarPreferencia((int) $idResidente, $datos, $idPreferencia);
            $this->responder(['success' => true, 'message' => 'Preferencia guardada.', 'id_preferencia' => $id]);
        } catch (InvalidArgumentException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function eliminarPreferencia(): void
    {
        $datos = $this->datosSolicitud();
        $idPreferencia = filter_var($_GET['api_id'] ?? $datos['id_preferencia'] ?? null, FILTER_VALIDATE_INT);
        $idResidente = filter_var($_GET['id_residente'] ?? $datos['id_residente'] ?? null, FILTER_VALIDATE_INT);
        if (!$idPreferencia || !$idResidente) {
            $this->responder(['success' => false, 'message' => 'Identificadores de preferencia y residente obligatorios.'], 422);
            return;
        }
        $eliminada = $this->residente->eliminarPreferencia((int) $idPreferencia, (int) $idResidente);
        $this->responder(
            ['success' => $eliminada, 'message' => $eliminada ? 'Preferencia eliminada.' : 'No se encuentra la preferencia.'],
            $eliminada ? 200 : 404
        );
    }

    public function registrarBaja(): void
    {
        $datos = $this->datosSolicitud();
        $idResidente = filter_var($_GET['api_id'] ?? $datos['id_residente'] ?? null, FILTER_VALIDATE_INT);
        $fecha = trim((string) ($datos['fecha_baja'] ?? ''));
        if (!$idResidente || !self::fechaValida($fecha)) {
            $this->responder(['success' => false, 'message' => 'Identificador y fecha de baja válida son obligatorios.'], 422);
            return;
        }
        try {
            $this->residente->registrarBaja((int) $idResidente, $fecha);
            $this->responder(['success' => true, 'message' => 'Baja registrada; se conserva el historial administrativo.']);
        } catch (InvalidArgumentException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    public function guardar(): void
    {
        $datos = $this->datosSolicitud();
        $campos = ['nombre', 'apellidos', 'fecha_ingreso'];

        foreach ($campos as $campo) {
            if (trim((string) ($datos[$campo] ?? '')) === '') {
                $this->responder(['success' => false, 'message' => "El campo {$campo} es obligatorio."], 422);
                return;
            }
        }
        if (isset($datos['dni']) && trim((string) $datos['dni']) !== ''
            && !preg_match('/^[0-9A-Za-z-]{5,20}$/', trim((string) $datos['dni']))) {
            $this->responder(['success' => false, 'message' => 'El DNI/documento no tiene un formato válido.'], 422);
            return;
        }

        $id = filter_var($datos['id_residente'] ?? null, FILTER_VALIDATE_INT) ?: null;
        if ($id && (array_key_exists('estado', $datos) || array_key_exists('fecha_baja', $datos))) {
            $this->responder(
                ['success' => false, 'message' => 'El estado y la fecha de baja se gestionan mediante la acción de baja.'],
                422
            );
            return;
        }

        $rutaFoto = null;
        $fotoAnterior = $id ? $this->residente->obtenerFotoPerfil((int) $id) : null;

        try {
            $rutaFoto = PerfilFoto::guardar($_FILES['foto_perfil'] ?? [], 'residentes');
            if ($rutaFoto !== null) {
                $datos['foto_perfil'] = $rutaFoto;
            }
            $idGuardado = $this->residente->guardar($datos, $id);
            if ($rutaFoto !== null && $fotoAnterior !== null) {
                PerfilFoto::eliminar($fotoAnterior);
            }
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->responder(['success' => true, 'message' => $id ? 'Residente actualizado.' : 'Residente creado.', 'id_residente' => $idGuardado]);
            } else {
                header('Location: index.php?action=residentes');
                exit;
            }
        } catch (RuntimeException $e) {
            PerfilFoto::eliminar($rutaFoto);
            $this->responder(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (PDOException $e) {
            PerfilFoto::eliminar($rutaFoto);
            $this->responder(['success' => false, 'message' => 'No se pudo guardar el residente.'], 409);
        }
    }

    public function fotoPerfil(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(404);
            return;
        }

        PerfilFoto::enviar($this->residente->obtenerFotoPerfil((int) $id));
    }

    public function eliminar(): void
    {
        $datos = $this->datosSolicitud();
        $id = filter_var($datos['id_residente'] ?? null, FILTER_VALIDATE_INT);

        if (!$id) {
            $this->responder(['success' => false, 'message' => 'Identificador de residente inválido.'], 422);
            return;
        }

        $eliminados = $this->residente->eliminar((int) $id);

        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->responder(
                ['success' => $eliminados > 0, 'message' => $eliminados > 0 ? 'Baja registrada; se conserva el historial.' : 'No se encuentra el residente activo.'],
                $eliminados > 0 ? 200 : 404
            );
        } else {
            header('Location: index.php?action=residentes');
            exit;
        }
    }

    private function datosSolicitud(): array
    {
        $datos = json_decode(file_get_contents('php://input'), true);
        $datos = is_array($datos) ? $datos : $_POST;
        $id = filter_var($_GET['api_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            $datos['id_residente'] ??= $id;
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
