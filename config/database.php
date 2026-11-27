<?php

class Database
{
    private string $host = 'localhost';
    private string $database = 'gestion_residencia';
    private string $username = 'root';
    private string $password = '';

    public function conectar(): PDO
    {
        $conexion = new PDO(
            "mysql:host={$this->host};dbname={$this->database};charset=utf8mb4",
            $this->username,
            $this->password
        );

        $conexion->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $conexion->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE,
            PDO::FETCH_ASSOC
        );

        return $conexion;
    }
}