<?php

require_once __DIR__ . '/../../config/database.php';

$db = (new Database())->conectar();
$accounts = [
    [
        'username' => 'admin_pruebas',
        'email' => 'admin.pruebas@example.test',
        'password' => (string) getenv('KOREISHA_ADMIN_PASSWORD'),
        'role' => 'Administrador'
    ],
    [
        'username' => 'sanitario_pruebas',
        'email' => 'sanitario.pruebas@example.test',
        'password' => (string) getenv('KOREISHA_TEST_NURSE_PASSWORD'),
        'role' => 'Personal sanitario'
    ],
    [
        'username' => 'empleado_pruebas',
        'email' => 'empleado.pruebas@example.test',
        'password' => (string) getenv('KOREISHA_TEST_EMPLOYEE_PASSWORD'),
        'role' => 'Empleado'
    ],
    [
        'username' => 'supervisor_pruebas',
        'email' => 'supervisor.pruebas@example.test',
        'password' => (string) getenv('KOREISHA_TEST_SUPERVISOR_PASSWORD'),
        'role' => 'Supervisor'
    ],
    [
        'username' => 'sanitario_pruebas_2',
        'email' => 'sanitario.pruebas.2@example.test',
        'password' => (string) getenv('KOREISHA_TEST_NURSE_ALT_PASSWORD'),
        'role' => 'Personal sanitario'
    ],
    [
        'username' => 'empleado_pruebas_2',
        'email' => 'empleado.pruebas.2@example.test',
        'password' => (string) getenv('KOREISHA_TEST_EMPLOYEE_ALT_PASSWORD'),
        'role' => 'Empleado'
    ]
];

$passwords = [];
foreach ($accounts as $account) {
    if (mb_strlen($account['password'], 'UTF-8') < 16) {
        throw new RuntimeException('Each test account requires a password of at least 16 characters.');
    }
    if (in_array($account['password'], $passwords, true)) {
        throw new RuntimeException('Each test account must have a different password.');
    }
    $passwords[] = $account['password'];
}

$db->beginTransaction();
try {
    foreach ($accounts as $account) {
        $saveUser = $db->prepare(
            "INSERT INTO usuarios (nombre_usuario, email, password_hash, estado)
             VALUES (:username, :email, :password_hash, 'Activo')
             ON DUPLICATE KEY UPDATE email = VALUES(email),
                                     password_hash = VALUES(password_hash),
                                     estado = 'Activo'"
        );
        $saveUser->execute([
            ':username' => $account['username'],
            ':email' => $account['email'],
            ':password_hash' => password_hash($account['password'], PASSWORD_DEFAULT)
        ]);

        $findUser = $db->prepare('SELECT id_usuario FROM usuarios WHERE nombre_usuario = :username');
        $findUser->execute([':username' => $account['username']]);
        $userId = (int) $findUser->fetchColumn();

        $findRole = $db->prepare('SELECT id_rol FROM roles WHERE nombre = :role');
        $findRole->execute([':role' => $account['role']]);
        $roleId = (int) $findRole->fetchColumn();
        if ($userId < 1 || $roleId < 1) {
            throw new RuntimeException('The expected test user or role was not found.');
        }

        $removeRoles = $db->prepare('DELETE FROM usuario_rol WHERE id_usuario = :user_id');
        $removeRoles->execute([':user_id' => $userId]);
        $assignRole = $db->prepare('INSERT INTO usuario_rol (id_usuario, id_rol) VALUES (:user_id, :role_id)');
        $assignRole->execute([':user_id' => $userId, ':role_id' => $roleId]);
    }

    $db->commit();
    fwrite(STDOUT, "Six fictional test accounts are ready.\n");
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}
