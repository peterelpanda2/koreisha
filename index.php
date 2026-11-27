<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controller/CentralController.php';

$action = (string) ($_GET['action'] ?? 'inicio');
$accionesReact = [
    'inicio',
    'login',
    'residentes',
    'sanitario',
    'gestion',
    'alertas',
    'usuarios',
    'informes',
    'auditoria',
    'sistema'
];
$aceptaJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && !$aceptaJson
    && in_array($action, $accionesReact, true)
) {
    require __DIR__ . '/view/react-shell.php';
    exit;
}

$database = new Database();
$db = $database->conectar();

$centralController = new CentralController($db);
$centralController->index();