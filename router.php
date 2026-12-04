<?php

$projectRoot = __DIR__;
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$decodedPath = rawurldecode($path);
$lowerPath = strtolower($decodedPath);

if (str_contains($decodedPath, '\\')
    || preg_match('~(?:^|/)\.[^/]+~', $lowerPath) === 1
    || preg_match('~(?:^|/)\.\.?(/|$)~', $decodedPath) === 1) {
    http_response_code(404);
    exit;
}

if ($lowerPath === '/credenciales_pruebas.txt'
    || preg_match('~^/(?:\.git|\.devcontainer|\.vscode|config|controller|model|view|tests|react)(?:/|$)~', $lowerPath) === 1
    || preg_match('~^/assets/(?:private|backups|reports)(?:/|$)~', $lowerPath) === 1) {
    http_response_code(404);
    exit;
}

if (preg_match('~^/api(?:/(.*))?$~', $decodedPath, $matches) === 1) {
    $_GET['route'] = trim($matches[1] ?? '', '/');
    require $projectRoot . '/api/index.php';
    return true;
}

if (preg_match('~\.php$~i', $decodedPath) === 1 && strtolower($decodedPath) !== '/index.php') {
    http_response_code(404);
    exit;
}

$file = $projectRoot . $decodedPath;
if ($decodedPath !== '/' && is_file($file)) {
    return false;
}

return false;
