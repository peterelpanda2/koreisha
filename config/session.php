<?php

function iniciarSesionSegura(?PDO $database = null): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $httpsActivo = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && strtolower((string) $_SERVER['HTTPS']) !== 'off';

    if (ini_set('session.use_strict_mode', '1') === false
        || ini_set('session.use_only_cookies', '1') === false) {
        throw new RuntimeException('No se pudo activar la configuración segura de sesión.');
    }

    if (getenv('KOREISHA_SESSION_DRIVER') === 'database') {
        require_once __DIR__ . '/database.php';
        require_once __DIR__ . '/DatabaseSessionHandler.php';
        $database = $database ?? (new Database())->conectar();
        $handler = new DatabaseSessionHandler($database);
        if (!session_set_save_handler($handler, true)) {
            throw new RuntimeException('No se pudo configurar el almacenamiento persistente de sesiones.');
        }
    } elseif (getenv('KOREISHA_SESSION_DRIVER') !== false
        && getenv('KOREISHA_SESSION_DRIVER') !== ''
        && getenv('KOREISHA_SESSION_DRIVER') !== 'files') {
        throw new RuntimeException('KOREISHA_SESSION_DRIVER debe ser "files" o "database".');
    }

    if (!session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $httpsActivo || getenv('VERCEL') === '1',
        'httponly' => true,
        'samesite' => 'Lax'
    ])) {
        throw new RuntimeException('No se pudieron configurar las cookies de sesión.');
    }

    if (!session_start()) {
        throw new RuntimeException('No se pudo iniciar la sesión.');
    }
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8')
        . '">';
}

function csrfValidar(array $datos): bool
{
    $enviado = (string) ($datos['csrf_token'] ?? '');
    $esperado = (string) ($_SESSION['csrf_token'] ?? '');
    return $esperado !== '' && hash_equals($esperado, $enviado);
}
