<?php

require_once __DIR__ . '/../../config/database.php';

$db = (new Database())->conectar();
$db->beginTransaction();

try {
    $db->exec("DELETE FROM residentes WHERE dni LIKE 'PT02RUNTIME-%'");
    $insert = $db->prepare(
        'INSERT INTO residentes (nombre, apellidos, dni, fecha_ingreso, estado)
         VALUES (:nombre, :apellidos, :dni, :fecha_ingreso, \'Activo\')'
    );
    $fecha = date('Y-m-d');
    for ($indice = 1; $indice <= 500; $indice++) {
        $sufijo = str_pad((string) $indice, 4, '0', STR_PAD_LEFT);
        $insert->execute([
            ':nombre' => 'Carga',
            ':apellidos' => 'PT02RUNTIME-' . $sufijo,
            ':dni' => 'PT02RUNTIME-' . $sufijo,
            ':fecha_ingreso' => $fecha
        ]);
    }

    $db->commit();
    fwrite(STDOUT, "500 fictional residents seeded for PT-02.\n");
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}
