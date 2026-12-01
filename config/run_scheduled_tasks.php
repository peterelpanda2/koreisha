<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../model/Alerta.php';
require_once __DIR__ . '/../model/CopiaSeguridad.php';

try {
    $db = (new Database())->conectar();
    (new Alerta($db))->sincronizarTareasPendientes();

    $admin = $db->query(
        "SELECT u.id_usuario
         FROM usuarios u
         INNER JOIN usuario_rol ur ON ur.id_usuario = u.id_usuario
         INNER JOIN roles r ON r.id_rol = ur.id_rol
         WHERE u.estado = 'Activo' AND r.nombre = 'Administrador'
         ORDER BY u.id_usuario
         LIMIT 1"
    )->fetchColumn();
    if (!$admin) {
        throw new RuntimeException('No existe una cuenta administradora activa para registrar la copia diaria.');
    }

    $copia = (new CopiaSeguridad($db))->crearDiaria((int) $admin);
    fwrite(STDOUT, $copia === null
        ? "La copia diaria ya existe; no se ha creado otra.\n"
        : "Copia diaria cifrada creada: {$copia['ubicacion']}\n");
} catch (Throwable $error) {
    error_log('Error en tareas programadas de Koreisha: ' . $error->getMessage());
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
