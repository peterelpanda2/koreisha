<?php

abstract class BaseModel
{
    protected PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    protected function registrarAuditoria(
        string $accion,
        string $entidad,
        ?int $idElemento,
        string $descripcion
    ): void {
        $usuarioId = (int) ($_SESSION['usuario_id'] ?? 0);
        if ($usuarioId <= 0) {
            return;
        }

        $consulta = $this->db->prepare(
            'INSERT INTO registros_modificaciones
             (id_usuario, fecha, accion, entidad_modificada, id_elemento, descripcion)
             VALUES (:id_usuario, NOW(), :accion, :entidad, :id_elemento, :descripcion)'
        );
        $consulta->execute([
            ':id_usuario' => $usuarioId,
            ':accion' => $accion,
            ':entidad' => $entidad,
            ':id_elemento' => $idElemento,
            ':descripcion' => mb_substr($descripcion, 0, 4000, 'UTF-8')
        ]);
    }
}
