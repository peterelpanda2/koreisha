<?php

require_once __DIR__ . '/BaseModel.php';

class Auditoria extends BaseModel
{
    public function obtenerTodas(): array
    {
        $consulta = $this->db->query(
            'SELECT r.*, u.nombre_usuario
             FROM registros_modificaciones r
             INNER JOIN usuarios u ON u.id_usuario = r.id_usuario
             ORDER BY r.fecha DESC
             LIMIT 500'
        );
        return $consulta->fetchAll();
    }
}
