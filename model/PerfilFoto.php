<?php

class PerfilFoto
{
    private const MAX_BYTES = 5242880;

    public static function guardar(array $archivo, string $tipo): ?string
    {
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('No se pudo recibir la foto. Vuelve a intentarlo.');
        }

        $temporal = $archivo['tmp_name'] ?? '';
        $tamano = (int) ($archivo['size'] ?? 0);
        if (!is_uploaded_file($temporal) || $tamano <= 0 || $tamano > self::MAX_BYTES) {
            throw new RuntimeException('La foto debe ser válida y no superar los 5 MB.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporal);
        $formatos = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif'
        ];
        $imageInfo = @getimagesize($temporal);
        if (!is_string($mime) || !isset($formatos[$mime]) || $imageInfo === false
            || $imageInfo[0] > 6000 || $imageInfo[1] > 6000
            || ($imageInfo[0] * $imageInfo[1]) > 20000000) {
            throw new RuntimeException('Formato no admitido. Usa una imagen JPG, PNG o WebP.');
        }

        if (!in_array($tipo, ['usuarios', 'residentes'], true)) {
            throw new RuntimeException('Tipo de perfil no válido.');
        }

        $prefijo = $tipo === 'usuarios' ? 'usuario-' : 'anciano-';
        $directorio = self::directorioBase() . DIRECTORY_SEPARATOR . $tipo;
        if (!is_dir($directorio) && !mkdir($directorio, 0750, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo preparar el almacenamiento privado de fotos.');
        }
        if (!is_writable($directorio)) {
            throw new RuntimeException('El servidor no tiene permiso para guardar fotos.');
        }

        $nombre = $prefijo . bin2hex(random_bytes(16)) . '.' . $formatos[$mime];
        if (!move_uploaded_file($temporal, $directorio . DIRECTORY_SEPARATOR . $nombre)) {
            throw new RuntimeException('No se pudo guardar la foto en el servidor.');
        }

        return 'profile-photos/' . $tipo . '/' . $nombre;
    }

    public static function eliminar(?string $ruta): void
    {
        $archivo = self::resolver($ruta);
        if ($archivo !== null && is_file($archivo) && !unlink($archivo)) {
            error_log('No se pudo borrar una foto de perfil sustituida: ' . basename($archivo));
        }
    }

    public static function enviar(?string $ruta): void
    {
        $archivo = self::resolver($ruta);
        if ($archivo === null || !is_file($archivo)) {
            http_response_code(404);
            exit;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/avif'], true)) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($archivo));
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        readfile($archivo);
    }

    private static function resolver(?string $ruta): ?string
    {
        if (!is_string($ruta)
            || !preg_match('~^profile-photos/(residentes|usuarios)/(?:anciano-|usuario-)?[a-f0-9]{32}\.(jpg|png|webp|avif)$~', $ruta)) {
            return null;
        }

        $base = self::directorioBase();
        $archivo = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, substr($ruta, strlen('profile-photos/')));

        return $archivo;
    }

    private static function directorioBase(): string
    {
        $configurado = trim((string) getenv('KOREISHA_PROFILE_PHOTO_DIR'));
        if ($configurado !== '') {
            return rtrim($configurado, '/\\');
        }

        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets'
            . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'profile-photos';
    }
}
