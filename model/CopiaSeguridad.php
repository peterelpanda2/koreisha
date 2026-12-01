<?php

require_once __DIR__ . '/BaseModel.php';

class CopiaSeguridad extends BaseModel
{
    public function obtenerTodas(): array
    {
        $consulta = $this->db->query(
            'SELECT c.*, u.nombre_usuario
             FROM copias_seguridad c
             INNER JOIN usuarios u ON u.id_usuario = c.id_usuario
             ORDER BY c.fecha_creacion DESC'
        );

        return $consulta->fetchAll();
    }

    public function crear(int $usuarioId, array $datos = []): array
    {
        $directorio = $this->directorioSeguro();
        $claveCifrado = (string) getenv('KOREISHA_BACKUP_KEY');
        if (strlen($claveCifrado) < 32) {
            throw new RuntimeException('KOREISHA_BACKUP_KEY debe contener al menos 32 caracteres.');
        }

        $nombreBase = 'koreisha-backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(6));
        $rutaTemporal = $directorio . DIRECTORY_SEPARATOR . $nombreBase . '.sql.tmp';
        $rutaCifradaTemporal = $directorio . DIRECTORY_SEPARATOR . $nombreBase . '.kbk.tmp';
        $rutaFinal = $directorio . DIRECTORY_SEPARATOR . $nombreBase . '.kbk';
        $archivo = @fopen($rutaTemporal, 'xb');

        if ($archivo === false) {
            throw new RuntimeException('No se pudo crear el archivo de copia de seguridad.');
        }

        try {
            $this->db->beginTransaction();
            $this->escribirVolcado($archivo);

            if (!fflush($archivo)) {
                throw new RuntimeException('No se pudieron guardar todos los datos de la copia.');
            }

            if (!fclose($archivo)) {
                $archivo = null;
                throw new RuntimeException('No se pudo cerrar el archivo de copia de seguridad.');
            }
            $archivo = null;

            $this->db->commit();

            $this->cifrar($rutaTemporal, $rutaCifradaTemporal, $claveCifrado);
            if (!rename($rutaCifradaTemporal, $rutaFinal)) {
                throw new RuntimeException('No se pudo finalizar el archivo cifrado de copia.');
            }
            if (!unlink($rutaTemporal)) {
                throw new RuntimeException('No se pudo eliminar el volcado SQL temporal sin cifrar.');
            }

            $checksum = hash_file('sha256', $rutaFinal);
            if (!is_string($checksum)) {
                throw new RuntimeException('No se pudo calcular el checksum de la copia.');
            }
            $this->aplicarRetencion($directorio);

            $ubicacion = basename($rutaFinal);
            $consulta = $this->db->prepare(
                'INSERT INTO copias_seguridad
                 (id_usuario, fecha_creacion, ubicacion, estado, observaciones)
                 VALUES (:id_usuario, NOW(), :ubicacion, :estado, :observaciones)'
            );
            $consulta->execute([
                ':id_usuario' => $usuarioId,
                ':ubicacion' => $ubicacion,
                ':estado' => 'Completada',
                ':observaciones' => ($datos['observaciones'] ?? 'Volcado SQL generado correctamente.')
                    . ' SHA-256: ' . $checksum
            ]);

            $this->registrarAuditoria(
                'INSERT',
                'copias_seguridad',
                (int) $this->db->lastInsertId(),
                'Creación de copia de seguridad completa con checksum SHA-256.'
            );

            return [
                'id_copia' => (int) $this->db->lastInsertId(),
                'ubicacion' => $ubicacion,
                'bytes' => filesize($rutaFinal)
            ];
        } catch (Throwable $e) {
            if (is_resource($archivo)) {
                fclose($archivo);
            }
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (is_file($rutaTemporal)) {
                unlink($rutaTemporal);
            }
            if (is_file($rutaCifradaTemporal)) {
                unlink($rutaCifradaTemporal);
            }
            if (is_file($rutaFinal)) {
                unlink($rutaFinal);
            }

            throw $e;
        }
    }

    public function crearDiaria(int $usuarioId): ?array
    {
        $marca = 'Copia automatica diaria ' . date('Y-m-d') . '.';
        $buscar = $this->db->prepare(
            "SELECT id_copia FROM copias_seguridad
             WHERE DATE(fecha_creacion) = CURDATE() AND observaciones LIKE :marca
             LIMIT 1"
        );
        $buscar->execute([':marca' => $marca . '%']);
        if ($buscar->fetchColumn()) {
            return null;
        }
        return $this->crear($usuarioId, ['observaciones' => $marca]);
    }

    private function escribirVolcado($archivo): void
    {
        $baseDatos = $this->db->query('SELECT DATABASE()')->fetchColumn();
        if (!is_string($baseDatos) || $baseDatos === '') {
            throw new RuntimeException('No se pudo identificar la base de datos para generar la copia.');
        }

        $this->escribir($archivo, "-- Copia de seguridad Koreisha\n");
        $this->escribir($archivo, '-- Base de datos: ' . $baseDatos . "\n");
        $this->escribir($archivo, '-- Generada: ' . date(DATE_ATOM) . "\n\n");
        $this->escribir($archivo, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tablas = $this->db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($tablas as $tabla) {
            $tabla = (string) $tabla;
            $tablaSql = $this->identificador($tabla);
            $crear = $this->db->query('SHOW CREATE TABLE ' . $tablaSql)->fetch(PDO::FETCH_ASSOC);

            if (!$crear || !isset($crear['Create Table'])) {
                throw new RuntimeException('No se pudo obtener la estructura de una tabla de la base de datos.');
            }

            $this->escribir($archivo, 'DROP TABLE IF EXISTS ' . $tablaSql . ";\n");
            $this->escribir($archivo, $crear['Create Table'] . ";\n\n");

            $consulta = $this->db->query('SELECT * FROM ' . $tablaSql);
            $columnas = [];
            $cantidadColumnas = $consulta->columnCount();
            for ($indice = 0; $indice < $cantidadColumnas; $indice++) {
                $meta = $consulta->getColumnMeta($indice);
                if (!is_array($meta) || !isset($meta['name'])) {
                    throw new RuntimeException('No se pudieron leer las columnas de una tabla.');
                }
                $columnas[] = $this->identificador((string) $meta['name']);
            }

            while ($fila = $consulta->fetch(PDO::FETCH_NUM)) {
                $valores = array_map(fn($valor): string => $this->valorSql($valor), $fila);
                $this->escribir(
                    $archivo,
                    'INSERT INTO ' . $tablaSql . ' (' . implode(', ', $columnas) . ') VALUES ('
                        . implode(', ', $valores) . ");\n"
                );
            }

            $this->escribir($archivo, "\n");
        }

        $this->escribir($archivo, "SET FOREIGN_KEY_CHECKS=1;\n");
    }

    public function restaurar(int $idCopia): void
    {
        $claveConfigurada = (string) getenv('KOREISHA_BACKUP_KEY');
        if (strlen($claveConfigurada) < 32 || !function_exists('openssl_decrypt')) {
            throw new RuntimeException('Configura una KOREISHA_BACKUP_KEY de al menos 32 caracteres y habilita OpenSSL.');
        }

        $consulta = $this->db->prepare('SELECT ubicacion, observaciones FROM copias_seguridad WHERE id_copia = :id');
        $consulta->execute([':id' => $idCopia]);
        $copia = $consulta->fetch();
        if (!$copia || !is_string($copia['ubicacion'])) {
            throw new InvalidArgumentException('No se encuentra la copia seleccionada.');
        }

        $nombre = basename($copia['ubicacion']);
        if ($nombre !== $copia['ubicacion'] || preg_match('/^koreisha-backup-[a-zA-Z0-9-]+\\.kbk$/', $nombre) !== 1) {
            throw new RuntimeException('La ubicación de la copia no es válida.');
        }
        $ruta = $this->directorioSeguro() . DIRECTORY_SEPARATOR . $nombre;
        $checksumGuardado = [];
        if (preg_match('/SHA-256: ([a-f0-9]{64})/', (string) $copia['observaciones'], $checksumGuardado) !== 1) {
            throw new RuntimeException('La copia no contiene un checksum válido.');
        }
        $checksumActual = is_file($ruta) ? hash_file('sha256', $ruta) : false;
        if (!is_string($checksumActual) || !hash_equals($checksumGuardado[1], $checksumActual)) {
            throw new RuntimeException('El archivo no existe o su checksum no coincide.');
        }

        $sql = $this->descifrar($ruta, $claveConfigurada);
        $this->restaurarVolcado($sql);
        $this->registrarAuditoria('UPDATE', 'copias_seguridad', $idCopia, 'Restauración de copia de seguridad.');
    }

    private function cifrar(string $rutaSql, string $rutaCifrada, string $claveConfigurada): void
    {
        if (!function_exists('openssl_encrypt')) {
            throw new RuntimeException('La extensión OpenSSL es necesaria para cifrar copias.');
        }

        $contenido = file_get_contents($rutaSql);
        if ($contenido === false) {
            throw new RuntimeException('No se pudo leer el archivo SQL antes de cifrarlo.');
        }
        $nonce = random_bytes(12);
        $tag = '';
        $cifrado = openssl_encrypt(
            $contenido,
            'aes-256-gcm',
            hash('sha256', $claveConfigurada, true),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag
        );
        if ($cifrado === false || strlen($tag) !== 16
            || file_put_contents($rutaCifrada, 'KRBK1' . $nonce . $tag . $cifrado, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo cifrar la copia de seguridad.');
        }
    }

    private function descifrar(string $ruta, string $claveConfigurada): string
    {
        $contenido = file_get_contents($ruta);
        if ($contenido === false || strlen($contenido) < 33 || substr($contenido, 0, 5) !== 'KRBK1') {
            throw new RuntimeException('El formato de la copia cifrada no es válido.');
        }
        $sql = openssl_decrypt(
            substr($contenido, 33),
            'aes-256-gcm',
            hash('sha256', $claveConfigurada, true),
            OPENSSL_RAW_DATA,
            substr($contenido, 5, 12),
            substr($contenido, 17, 16)
        );
        if (!is_string($sql)) {
            throw new RuntimeException('No se pudo autenticar o descifrar la copia de seguridad.');
        }
        return $sql;
    }

    private function restaurarVolcado(string $sql): void
    {
        if (strpos($sql, '-- Copia de seguridad Koreisha') !== 0) {
            throw new RuntimeException('El contenido de la copia no tiene el formato esperado.');
        }
        $this->db->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($this->separarSentencias($sql) as $sentencia) {
                if (trim($sentencia) !== '') {
                    $this->db->exec($sentencia);
                }
            }
        } finally {
            $this->db->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function separarSentencias(string $sql): array
    {
        $sentencias = [];
        $actual = '';
        $comilla = '';
        $escape = false;
        $longitud = strlen($sql);
        for ($i = 0; $i < $longitud; $i++) {
            $caracter = $sql[$i];
            if ($comilla !== '') {
                $actual .= $caracter;
                if ($escape) {
                    $escape = false;
                } elseif ($caracter === '\\' && $comilla !== '`') {
                    $escape = true;
                } elseif ($caracter === $comilla) {
                    if ($i + 1 < $longitud && $sql[$i + 1] === $comilla) {
                        $actual .= $sql[++$i];
                    } else {
                        $comilla = '';
                    }
                }
                continue;
            }
            if ($caracter === "'" || $caracter === '"' || $caracter === '`') {
                $comilla = $caracter;
                $actual .= $caracter;
            } elseif ($caracter === ';') {
                $sentencias[] = $actual;
                $actual = '';
            } else {
                $actual .= $caracter;
            }
        }
        if ($actual !== '') {
            $sentencias[] = $actual;
        }
        return $sentencias;
    }

    private function aplicarRetencion(string $directorio): void
    {
        $consulta = $this->db->prepare(
            'SELECT id_copia, ubicacion FROM copias_seguridad
             WHERE fecha_creacion < DATE_SUB(NOW(), INTERVAL 30 DAY)'
        );
        $consulta->execute();
        $caducadas = $consulta->fetchAll();
        $eliminarRegistro = $this->db->prepare('DELETE FROM copias_seguridad WHERE id_copia = :id');
        foreach ($caducadas as $copia) {
            $nombre = basename((string) $copia['ubicacion']);
            if ($nombre === $copia['ubicacion'] && preg_match('/^koreisha-backup-[a-zA-Z0-9-]+\\.kbk$/', $nombre) === 1) {
                $ruta = $directorio . DIRECTORY_SEPARATOR . $nombre;
                if (is_file($ruta) && !unlink($ruta)) {
                    throw new RuntimeException('No se pudo eliminar una copia expirada durante la retención.');
                }
            }
            $eliminarRegistro->execute([':id' => $copia['id_copia']]);
        }
    }

    private function directorioSeguro(): string
    {
        $directorio = (string) getenv('KOREISHA_BACKUP_DIR');
        if ($directorio === '') {
            $directorio = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'koreisha-backups';
        }
        if (!is_dir($directorio) && !mkdir($directorio, 0700, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo crear el directorio externo de copias de seguridad.');
        }
        $real = realpath($directorio);
        if ($real === false || !is_writable($real)) {
            throw new RuntimeException('El directorio externo de copias no existe o no permite escritura.');
        }
        $candidatosWeb = [dirname(__DIR__), (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')];
        foreach ($candidatosWeb as $raiz) {
            $raizReal = $raiz !== '' ? realpath($raiz) : false;
            if ($raizReal !== false && $this->estaDentro($real, $raizReal)) {
                throw new RuntimeException('KOREISHA_BACKUP_DIR debe estar fuera del directorio web y del proyecto.');
            }
        }
        return $real;
    }

    private function estaDentro(string $ruta, string $raiz): bool
    {
        $ruta = rtrim(strtolower(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $ruta)), DIRECTORY_SEPARATOR);
        $raiz = rtrim(strtolower(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $raiz)), DIRECTORY_SEPARATOR);
        return $ruta === $raiz || strpos($ruta, $raiz . DIRECTORY_SEPARATOR) === 0;
    }

    private function identificador(string $identificador): string
    {
        return '`' . str_replace('`', '``', $identificador) . '`';
    }

    private function valorSql($valor): string
    {
        if ($valor === null) {
            return 'NULL';
        }

        if (is_int($valor) || is_float($valor)) {
            return (string) $valor;
        }

        $valorSql = $this->db->quote((string) $valor);
        if ($valorSql === false) {
            throw new RuntimeException('No se pudo codificar un valor de la base de datos en el volcado.');
        }

        return $valorSql;
    }

    private function escribir($archivo, string $contenido): void
    {
        $longitud = strlen($contenido);
        $escritos = 0;

        while ($escritos < $longitud) {
            $resultado = fwrite($archivo, substr($contenido, $escritos));
            if ($resultado === false || $resultado === 0) {
                throw new RuntimeException('Error al escribir el archivo de copia de seguridad.');
            }
            $escritos += $resultado;
        }
    }
}
