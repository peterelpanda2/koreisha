<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

class AuthorizationException extends RuntimeException
{
}

class CentralController
{
    private PDO $db;

    /**
     * Constructor del controlador central.
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;

        iniciarSesionSegura($this->db);
    }

    /**
     * Punto de entrada principal de la aplicación.
     */
    public function index(): void
    {
        try {
            $accion = $_GET['action'] ?? 'inicio';
            $metodo = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            if (!in_array($metodo, ['GET', 'HEAD', 'OPTIONS'], true) && $accion !== 'login') {
                $datosCsrf = json_decode(file_get_contents('php://input'), true);
                if (!is_array($datosCsrf)) {
                    $datosCsrf = $_POST;
                } else {
                    $_POST = $datosCsrf;
                }
                if (!csrfValidar($datosCsrf)) {
                    $this->responder([
                        'success' => false,
                        'message' => 'La sesión de seguridad no es válida.'
                    ], 403);
                    return;
                }
            }

            // Acciones públicas.
            if ($accion === 'login') {
                $this->ejecutar(
                    'AuthController',
                    'login'
                );
                return;
            }

            // Comprobar autenticación.
            if (!$this->estaAutenticado()) {
                $this->responder([
                    'success' => false,
                    'message' => 'Debes iniciar sesión.'
                ], 401);
                return;
            }

            if (!$this->sesionActiva()) {
                return;
            }

            $this->cargarPermisosSesion();

            // Enrutamiento de las acciones.
            switch ($accion) {

                // INICIO
                case 'inicio':
                    $this->mostrarInicio();
                    break;

                case 'me':
                    $this->responder([
                        'success' => true,
                        'usuario' => [
                            'id_usuario' => (int) $_SESSION['usuario_id'],
                            'nombre_usuario' => (string) ($_SESSION['usuario_nombre'] ?? 'Usuario'),
                            'roles' => (string) ($_SESSION['usuario_rol'] ?? ''),
                            'foto_perfil' => !empty($_SESSION['usuario_foto'])
                                ? 'index.php?action=foto_usuario&id=' . (int) $_SESSION['usuario_id']
                                : null
                        ],
                        'permisos' => array_keys($_SESSION['usuario_permisos'] ?? []),
                        'csrf_token' => (string) ($_SESSION['csrf_token'] ?? '')
                    ]);
                    break;

                // AUTENTICACIÓN
                case 'logout':
                    $this->ejecutar(
                        'AuthController',
                        'logout'
                    );
                    break;

                // RESIDENTES
                case 'residentes':
                    $this->ejecutar(
                        'ResidenteController',
                        'index',
                        'residentes_consultar'
                    );
                    break;

                case 'habitaciones':
                    $this->ejecutar(
                        'ResidenteController',
                        'habitaciones',
                        'residentes_consultar'
                    );
                    break;

                case 'guardar_residente':
                    $this->ejecutar(
                        'ResidenteController',
                        'guardar',
                        'residentes_gestionar'
                    );
                    break;

                case 'asignar_habitacion':
                    $this->ejecutar(
                        'ResidenteController',
                        'asignarHabitacion',
                        'residentes_gestionar'
                    );
                    break;

                case 'guardar_contacto':
                    $this->ejecutar(
                        'ResidenteController',
                        'guardarContacto',
                        'residentes_gestionar'
                    );
                    break;

                case 'eliminar_contacto':
                    $this->ejecutar(
                        'ResidenteController',
                        'eliminarContacto',
                        'residentes_gestionar'
                    );
                    break;

                case 'guardar_datos_administrativos':
                    $this->ejecutar(
                        'ResidenteController',
                        'guardarDatosAdministrativos',
                        'residentes_gestionar'
                    );
                    break;

                case 'guardar_preferencia':
                    $this->ejecutar(
                        'ResidenteController',
                        'guardarPreferencia',
                        'residentes_gestionar'
                    );
                    break;

                case 'eliminar_preferencia':
                    $this->ejecutar(
                        'ResidenteController',
                        'eliminarPreferencia',
                        'residentes_gestionar'
                    );
                    break;

                case 'registrar_baja':
                    $this->ejecutar(
                        'ResidenteController',
                        'registrarBaja',
                        'residentes_gestionar'
                    );
                    break;

                case 'eliminar_residente':
                    $this->ejecutar(
                        'ResidenteController',
                        'eliminar',
                        'residentes_gestionar'
                    );
                    break;

                case 'foto_residente':
                    $this->ejecutar(
                        'ResidenteController',
                        'fotoPerfil',
                        'residentes_consultar'
                    );
                    break;

                // INFORMACIÓN SANITARIA
                case 'sanitario':
                    $this->ejecutar(
                        'SanitarioController',
                        'index',
                        'sanitario_consultar'
                    );
                    break;

                case 'guardar_dato_sanitario':
                    $this->ejecutar(
                        'SanitarioController',
                        'guardar',
                        'sanitario_gestionar'
                    );
                    break;

                case 'medicaciones':
                    $this->ejecutar(
                        'SanitarioController',
                        'medicaciones',
                        'sanitario_consultar'
                    );
                    break;

                case 'guardar_medicacion':
                    $this->ejecutar(
                        'SanitarioController',
                        'guardarMedicacion',
                        'sanitario_gestionar'
                    );
                    break;

                case 'registrar_administracion':
                    $this->ejecutar(
                        'SanitarioController',
                        'registrarAdministracion',
                        'sanitario_gestionar'
                    );
                    break;

                // GESTIÓN DE TAREAS E INCIDENCIAS
                case 'gestion':
                    $this->ejecutar(
                        'GestionController',
                        'index',
                        'tareas_consultar'
                    );
                    break;

                case 'alertas':
                    $this->ejecutar(
                        'AlertaController',
                        'index',
                        'tareas_consultar'
                    );
                    break;

                case 'resumen':
                    $this->ejecutar(
                        'AlertaController',
                        'resumen',
                        'tareas_consultar'
                    );
                    break;

                case 'marcar_alerta':
                    $this->ejecutar(
                        'AlertaController',
                        'marcar',
                        'tareas_consultar'
                    );
                    break;

                case 'guardar_tarea':
                    $this->ejecutar(
                        'GestionController',
                        'guardarTarea',
                        'tareas_gestionar'
                    );
                    break;

                case 'guardar_incidencia':
                    $this->ejecutar(
                        'GestionController',
                        'guardarIncidencia',
                        'incidencias_gestionar'
                    );
                    break;

                case 'actualizar_seguimiento_incidencia':
                    $this->ejecutar(
                        'GestionController',
                        'actualizarSeguimientoIncidencia',
                        'incidencias_gestionar'
                    );
                    break;

                case 'cambiar_estado_tarea':
                    $this->ejecutar(
                        'GestionController',
                        'cambiarEstadoTarea',
                        'tareas_gestionar'
                    );
                    break;

                case 'asignar_tarea':
                    $this->ejecutar(
                        'GestionController',
                        'asignarTarea',
                        'tareas_gestionar'
                    );
                    break;

                case 'guardar_empleado':
                    $this->ejecutar(
                        'GestionController',
                        'guardarEmpleado',
                        'tareas_gestionar'
                    );
                    break;

                case 'guardar_plan':
                    $this->ejecutar(
                        'GestionController',
                        'guardarPlan',
                        'tareas_gestionar'
                    );
                    break;

                // USUARIOS Y PERMISOS
                case 'usuarios':
                    $this->ejecutar(
                        'UsuarioController',
                        'index',
                        'usuarios_gestionar'
                    );
                    break;

                case 'guardar_usuario':
                    $this->ejecutar(
                        'UsuarioController',
                        'guardar',
                        'usuarios_gestionar'
                    );
                    break;

                case 'desactivar_usuario':
                    $this->ejecutar(
                        'UsuarioController',
                        'desactivar',
                        'usuarios_gestionar'
                    );
                    break;

                case 'foto_usuario':
                    $idUsuarioFoto = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
                    if (!$idUsuarioFoto) {
                        http_response_code(404);
                        break;
                    }
                    if ($idUsuarioFoto !== (int) $_SESSION['usuario_id']) {
                        $this->comprobarPermiso('usuarios_gestionar');
                    }
                    $this->ejecutar(
                        'UsuarioController',
                        'fotoPerfil'
                    );
                    break;

                // INFORMES Y AUDITORÍA
                case 'informes':
                    $this->ejecutar(
                        'InformeController',
                        'index',
                        'informes_gestionar'
                    );
                    break;

                case 'auditoria':
                    $this->ejecutar(
                        'AuditoriaController',
                        'index',
                        'auditoria_consultar'
                    );
                    break;

                case 'generar_informe':
                    $this->ejecutar(
                        'InformeController',
                        'generar',
                        'informes_gestionar'
                    );
                    break;

                case 'descargar_informe':
                    $this->ejecutar(
                        'InformeController',
                        'descargar',
                        'informes_gestionar'
                    );
                    break;

                // SISTEMA
                case 'sistema':
                    $this->ejecutar(
                        'SistemaController',
                        'index',
                        'sistema_gestionar'
                    );
                    break;

                case 'crear_copia':
                    $this->ejecutar(
                        'SistemaController',
                        'crearCopia',
                        'sistema_gestionar'
                    );
                    break;

                case 'restaurar_copia':
                    $this->ejecutar(
                        'SistemaController',
                        'restaurarCopia',
                        'sistema_gestionar'
                    );
                    break;

                // ACCIÓN NO ENCONTRADA
                default:
                    $this->responder([
                        'success' => false,
                        'message' => 'La acción solicitada no existe.'
                    ], 404);
                    break;
            }

        } catch (AuthorizationException $e) {
            $this->responder(['success' => false, 'message' => $e->getMessage()], 403);

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $this->responder([
                'success' => false,
                'message' => 'Error interno de la aplicación.'
            ], 500);
        }
    }

    /**
     * Ejecuta un controlador y su método.
     */
    private function ejecutar(
        string $nombre,
        string $metodo,
        ?string $permiso = null
    ): void {

        // Comprobar permisos cuando sean necesarios.
        if ($permiso !== null) {
            $this->comprobarPermiso($permiso);
        }

        $ruta = __DIR__ . '/' . $nombre . '.php';

        if (!file_exists($ruta)) {
            throw new RuntimeException(
                'No se encuentra el controlador solicitado.'
            );
        }

        require_once $ruta;

        if (!class_exists($nombre)) {
            throw new RuntimeException(
                'La clase del controlador no existe.'
            );
        }

        $controlador = new $nombre($this->db);

        if (!is_callable([$controlador, $metodo])) {
            throw new RuntimeException(
                'El método solicitado no está disponible.'
            );
        }

        $controlador->$metodo();
    }

    /**
     * Comprueba si hay un usuario autenticado.
     */
    private function estaAutenticado(): bool
    {
        return isset($_SESSION['usuario_id']);
    }

    private function sesionActiva(): bool
    {
        $consulta = $this->db->prepare(
            "SELECT estado FROM usuarios WHERE id_usuario = :id LIMIT 1"
        );
        $consulta->execute([':id' => (int) $_SESSION['usuario_id']]);
        if ($consulta->fetchColumn() === 'Activo') {
            return true;
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $cookie['path'],
                $cookie['domain'],
                $cookie['secure'],
                $cookie['httponly']
            );
        }
        session_destroy();
        $this->responder(['success' => false, 'message' => 'La cuenta está inactiva. Inicia sesión con una cuenta activa.'], 401);
        return false;
    }

    /**
     * Comprueba los permisos del usuario en MySQL.
     */
    private function comprobarPermiso(string $permiso): void
    {
        $nombresPermisos = [
            'tareas_consultar' => 'tareas.consultar',
            'informes_gestionar' => 'informes.consultar',
            'sistema_gestionar' => 'copias.gestionar'
        ];

        $permiso = $nombresPermisos[$permiso]
            ?? str_replace('_', '.', $permiso);

        $sql = "
            SELECT COUNT(*)
            FROM usuario_rol ur
            INNER JOIN rol_permiso rp
                ON ur.id_rol = rp.id_rol
            INNER JOIN permisos p
                ON rp.id_permiso = p.id_permiso
            WHERE ur.id_usuario = :usuario_id
            AND p.nombre = :permiso
        ";

        $consulta = $this->db->prepare($sql);

        $consulta->execute([
            ':usuario_id' => $_SESSION['usuario_id'],
            ':permiso' => $permiso
        ]);

        if ((int) $consulta->fetchColumn() === 0) {
            throw new AuthorizationException(
                'No tienes permisos para realizar esta acción.'
            );
        }
    }

    /**
     * Carga los permisos vigentes para construir la navegación autorizada.
     */
    private function cargarPermisosSesion(): void
    {
        $consulta = $this->db->prepare(
            'SELECT DISTINCT p.nombre
             FROM usuario_rol ur
             INNER JOIN rol_permiso rp ON ur.id_rol = rp.id_rol
             INNER JOIN permisos p ON rp.id_permiso = p.id_permiso
             WHERE ur.id_usuario = :usuario_id'
        );
        $consulta->execute([':usuario_id' => $_SESSION['usuario_id']]);
        $permisos = $consulta->fetchAll(PDO::FETCH_COLUMN);
        $_SESSION['usuario_permisos'] = array_fill_keys($permisos, true);
    }

    /**
     * Muestra la página principal.
     */
    private function mostrarInicio(): void
    {
        $this->responder([
            'success' => true,
            'message' => 'Bienvenido a la aplicación de gestión de la residencia.',
            'usuario' => $_SESSION['usuario_id']
        ]);
    }

    /**
     * Devuelve respuestas JSON.
     */
    private function responder(
        array $datos,
        int $codigo = 200
    ): void {

        http_response_code($codigo);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE
        );
    }
}