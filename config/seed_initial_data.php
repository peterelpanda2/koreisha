<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/database.php';

$nombreUsuario = trim((string) getenv('KOREISHA_ADMIN_USERNAME'));
$email = trim((string) getenv('KOREISHA_ADMIN_EMAIL'));
$password = (string) getenv('KOREISHA_ADMIN_PASSWORD');

if ($nombreUsuario === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password, 'UTF-8') < 16) {
    fwrite(STDERR, "Define KOREISHA_ADMIN_USERNAME, KOREISHA_ADMIN_EMAIL y KOREISHA_ADMIN_PASSWORD (16 caracteres minimo).\n");
    exit(1);
}

$permisos = [
    'residentes.consultar' => 'Consultar residentes',
    'residentes.gestionar' => 'Gestionar residentes',
    'sanitario.consultar' => 'Consultar informacion sanitaria',
    'sanitario.gestionar' => 'Gestionar informacion sanitaria',
    'tareas.consultar' => 'Consultar tareas y alertas',
    'tareas.gestionar' => 'Gestionar planes, tareas y personal',
    'incidencias.gestionar' => 'Gestionar incidencias',
    'usuarios.gestionar' => 'Gestionar usuarios y roles',
    'informes.consultar' => 'Consultar y generar informes',
    'auditoria.consultar' => 'Consultar auditoria',
    'copias.gestionar' => 'Gestionar copias de seguridad'
];

$roles = [
    'Administrador' => array_keys($permisos),
    'Personal sanitario' => [
        'residentes.consultar', 'sanitario.consultar', 'sanitario.gestionar',
        'tareas.consultar', 'tareas.gestionar', 'incidencias.gestionar'
    ],
    'Empleado' => ['residentes.consultar', 'tareas.consultar'],
    'Supervisor' => [
        'residentes.consultar', 'sanitario.consultar', 'tareas.consultar',
        'incidencias.gestionar', 'informes.consultar', 'auditoria.consultar'
    ]
];

$db = (new Database())->conectar();
$db->beginTransaction();

try {
    $insertarPermiso = $db->prepare(
        'INSERT INTO permisos (nombre, descripcion) VALUES (:nombre, :descripcion)
         ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion)'
    );
    foreach ($permisos as $nombre => $descripcion) {
        $insertarPermiso->execute([':nombre' => $nombre, ':descripcion' => $descripcion]);
    }

    $insertarRol = $db->prepare(
        'INSERT INTO roles (nombre, descripcion) VALUES (:nombre, :descripcion)
         ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion)'
    );
    foreach (array_keys($roles) as $nombre) {
        $insertarRol->execute([':nombre' => $nombre, ':descripcion' => 'Rol de acceso Koreisha.']);
    }

    $buscarRol = $db->prepare('SELECT id_rol FROM roles WHERE nombre = :nombre');
    $buscarPermiso = $db->prepare('SELECT id_permiso FROM permisos WHERE nombre = :nombre');
    $asignarPermiso = $db->prepare(
        'INSERT IGNORE INTO rol_permiso (id_rol, id_permiso) VALUES (:id_rol, :id_permiso)'
    );
    foreach ($roles as $nombreRol => $permisosRol) {
        $buscarRol->execute([':nombre' => $nombreRol]);
        $idRol = (int) $buscarRol->fetchColumn();
        $limpiarPermisos = $db->prepare('DELETE FROM rol_permiso WHERE id_rol = :id_rol');
        $limpiarPermisos->execute([':id_rol' => $idRol]);
        foreach ($permisosRol as $nombrePermiso) {
            $buscarPermiso->execute([':nombre' => $nombrePermiso]);
            $asignarPermiso->execute([
                ':id_rol' => $idRol,
                ':id_permiso' => (int) $buscarPermiso->fetchColumn()
            ]);
        }
    }

    $buscarAdmin = $db->prepare('SELECT id_usuario FROM usuarios WHERE nombre_usuario = :nombre LIMIT 1');
    $buscarAdmin->execute([':nombre' => $nombreUsuario]);
    $idAdmin = (int) $buscarAdmin->fetchColumn();
    if ($idAdmin === 0) {
        $crearAdmin = $db->prepare(
            "INSERT INTO usuarios (nombre_usuario, email, password_hash, estado)
             VALUES (:nombre, :email, :password_hash, 'Activo')"
        );
        $crearAdmin->execute([
            ':nombre' => $nombreUsuario,
            ':email' => $email,
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT)
        ]);
        $idAdmin = (int) $db->lastInsertId();
    }

    $buscarRol->execute([':nombre' => 'Administrador']);
    $idRolAdmin = (int) $buscarRol->fetchColumn();
    $asignarAdmin = $db->prepare('INSERT IGNORE INTO usuario_rol (id_usuario, id_rol) VALUES (:usuario, :rol)');
    $asignarAdmin->execute([':usuario' => $idAdmin, ':rol' => $idRolAdmin]);

    $db->commit();
    fwrite(STDOUT, "Roles, permisos y administrador inicial preparados.\n");
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}
