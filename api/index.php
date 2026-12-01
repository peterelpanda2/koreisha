<?php

$route = trim((string) ($_GET['route'] ?? ''), '/');
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
header('Cache-Control: no-store');

$routes = [
    'login' => ['POST' => 'login'],
    'logout' => ['POST' => 'logout'],
    'me' => ['GET' => 'me'],
    'resumen' => ['GET' => 'resumen'],
    'habitaciones' => ['GET' => 'habitaciones'],
    'residentes' => ['GET' => 'residentes', 'POST' => 'guardar_residente'],
    'sanitario' => ['GET' => 'sanitario', 'POST' => 'guardar_dato_sanitario'],
    'medicaciones' => ['GET' => 'medicaciones', 'POST' => 'guardar_medicacion'],
    'tareas' => ['GET' => 'gestion', 'POST' => 'guardar_tarea'],
    'empleados' => ['POST' => 'guardar_empleado'],
    'planes' => ['POST' => 'guardar_plan'],
    'incidencias' => ['GET' => 'gestion', 'POST' => 'guardar_incidencia'],
    'alertas' => ['GET' => 'alertas'],
    'usuarios' => ['GET' => 'usuarios', 'POST' => 'guardar_usuario'],
    'informes' => ['GET' => 'informes', 'POST' => 'generar_informe'],
    'auditoria' => ['GET' => 'auditoria'],
    'copias-seguridad' => ['GET' => 'sistema', 'POST' => 'crear_copia'],
    'copias-seguridad/restaurar' => ['POST' => 'restaurar_copia']
];

$routeParameters = [];
if (preg_match('/^medicaciones\/([1-9][0-9]*)\/administraciones$/', $route, $matches) === 1) {
    $route = 'medicaciones/{id}/administraciones';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['POST' => 'registrar_administracion'];
} elseif (preg_match('/^residentes\/([1-9][0-9]*)\/contactos$/', $route, $matches) === 1) {
    $route = 'residentes/{id}/contactos';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['POST' => 'guardar_contacto'];
} elseif (preg_match('/^residentes\/([1-9][0-9]*)\/datos-administrativos$/', $route, $matches) === 1) {
    $route = 'residentes/{id}/datos-administrativos';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['PUT' => 'guardar_datos_administrativos'];
} elseif (preg_match('/^contactos\/([1-9][0-9]*)$/', $route, $matches) === 1) {
    $route = 'contactos/{id}';
    $routeParameters['api_contacto_id'] = $matches[1];
    $routes[$route] = ['PUT' => 'guardar_contacto', 'DELETE' => 'eliminar_contacto'];
} elseif (preg_match('/^residentes\/([1-9][0-9]*)\/habitacion$/', $route, $matches) === 1) {
    $route = 'residentes/{id}/habitacion';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['POST' => 'asignar_habitacion'];
} elseif (preg_match('/^residentes\/([1-9][0-9]*)\/preferencias$/', $route, $matches) === 1) {
    $route = 'residentes/{id}/preferencias';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['POST' => 'guardar_preferencia'];
} elseif (preg_match('/^residentes\/([1-9][0-9]*)\/baja$/', $route, $matches) === 1) {
    $route = 'residentes/{id}/baja';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['PATCH' => 'registrar_baja'];
} elseif (preg_match('/^preferencias\/([1-9][0-9]*)$/', $route, $matches) === 1) {
    $route = 'preferencias/{id}';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['PUT' => 'guardar_preferencia', 'DELETE' => 'eliminar_preferencia'];
} elseif (preg_match('/^residentes\/([1-9][0-9]*)\/historia-sanitaria$/', $route, $matches) === 1) {
    $route = 'residentes/{id}/historia-sanitaria';
    $routeParameters['id_residente'] = $matches[1];
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['GET' => 'sanitario'];
} elseif (preg_match('/^residentes\/([1-9][0-9]*)$/', $route, $matches) === 1) {
    $route = 'residentes/{id}';
    $routeParameters['buscar'] = $matches[1];
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['GET' => 'residentes', 'PUT' => 'guardar_residente', 'DELETE' => 'eliminar_residente'];
} elseif (preg_match('/^tareas\/([1-9][0-9]*)\/estado$/', $route, $matches) === 1) {
    $route = 'tareas/{id}/estado';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['PATCH' => 'cambiar_estado_tarea'];
} elseif (preg_match('/^tareas\/([1-9][0-9]*)\/asignaciones$/', $route, $matches) === 1) {
    $route = 'tareas/{id}/asignaciones';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['POST' => 'asignar_tarea'];
} elseif (preg_match('/^incidencias\/([1-9][0-9]*)\/seguimiento$/', $route, $matches) === 1) {
    $route = 'incidencias/{id}/seguimiento';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['PATCH' => 'actualizar_seguimiento_incidencia'];
} elseif (preg_match('/^alertas\/([1-9][0-9]*)\/estado$/', $route, $matches) === 1) {
    $route = 'alertas/{id}/estado';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['PATCH' => 'marcar_alerta'];
} elseif (preg_match('/^usuarios\/([1-9][0-9]*)$/', $route, $matches) === 1) {
    $route = 'usuarios/{id}';
    $routeParameters['api_id'] = $matches[1];
    $routes[$route] = ['PUT' => 'guardar_usuario', 'DELETE' => 'desactivar_usuario'];
}

if (!isset($routes[$route])) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'La ruta solicitada no existe.'], JSON_UNESCAPED_UNICODE);
    return;
}

unset($_GET['action'], $_GET['api_id'], $_GET['api_collection'], $_GET['route']);

if (!isset($routes[$route][$method])) {
    header('Allow: ' . implode(', ', array_keys($routes[$route])));
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'El método HTTP no está permitido para esta ruta.'], JSON_UNESCAPED_UNICODE);
    return;
}

foreach ($routeParameters as $name => $value) {
    $_GET[$name] = $value;
}
if ($method === 'GET' && in_array($route, ['tareas', 'incidencias'], true)) {
    $_GET['api_collection'] = $route;
}
$_GET['action'] = $routes[$route][$method];
$_SERVER['HTTP_ACCEPT'] = 'application/json';

require dirname(__DIR__) . '/index.php';
