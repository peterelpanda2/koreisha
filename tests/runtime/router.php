<?php

$projectRoot = dirname(__DIR__, 2);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (strtolower(rawurldecode($path)) === '/credenciales_pruebas.txt') {
    http_response_code(404);
    return true;
}

if (preg_match('~^/api(?:/(.*))?$~', $path, $matches) === 1) {
    $_GET['route'] = trim($matches[1] ?? '', '/');
    require $projectRoot . '/api/index.php';
    return true;
}

$file = $projectRoot . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}

return false;
