<?php

class Database
{
    private string $host;
    private string $database;
    private string $username;
    private string $password;

    public function __construct()
    {
        $this->host = (string) (getenv('KOREISHA_DB_HOST') ?: 'localhost');
        $this->database = (string) (getenv('KOREISHA_DB_NAME') ?: 'gestion_residencia');
        $this->username = (string) getenv('KOREISHA_DB_USER');
        $this->password = (string) getenv('KOREISHA_DB_PASSWORD');
        if ($this->username === '' || $this->password === '') {
            throw new RuntimeException('Configura KOREISHA_DB_USER y KOREISHA_DB_PASSWORD en el entorno.');
        }
    }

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