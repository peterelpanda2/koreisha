<?php

class Database
{
    private string $host;
    private int $port;
    private string $database;
    private string $username;
    private string $password;
    private string $sslCa;

    public function __construct()
    {
        $this->host = (string) (getenv('KOREISHA_DB_HOST') ?: 'localhost');
        $this->port = (int) (getenv('KOREISHA_DB_PORT') ?: 3306);
        $this->database = (string) (getenv('KOREISHA_DB_NAME') ?: 'gestion_residencia');
        $this->username = (string) getenv('KOREISHA_DB_USER');
        $this->password = (string) getenv('KOREISHA_DB_PASSWORD');
        $this->sslCa = (string) (getenv('KOREISHA_DB_SSL_CA') ?: '');
        if ($this->username === '' || $this->password === '') {
            throw new RuntimeException('Configura KOREISHA_DB_USER y KOREISHA_DB_PASSWORD en el entorno.');
        }
        if ($this->port < 1 || $this->port > 65535) {
            throw new RuntimeException('KOREISHA_DB_PORT debe ser un puerto válido.');
        }
    }

    public function conectar(): PDO
    {
        $opciones = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ];
        if ($this->sslCa !== '') {
            if (!is_file($this->sslCa) || !is_readable($this->sslCa)) {
                throw new RuntimeException('KOREISHA_DB_SSL_CA debe apuntar a un certificado CA legible.');
            }
            $opciones[PDO::MYSQL_ATTR_SSL_CA] = $this->sslCa;
            $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }

        return new PDO(
            "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4",
            $this->username,
            $this->password,
            $opciones
        );
    }
}