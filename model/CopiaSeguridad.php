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
        $directorio = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets'
            . DIRECTORY_SEPARATOR . 'backups';

        if (!is_dir($directorio) && !mkdir($directorio, 0750, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo crear el directorio privado de copias de seguridad.');
        }

        if (!is_writable($directorio)) {
            throw new RuntimeException('El servidor no tiene permiso de escritura en assets/backups.');
        }

        $nombreArchivo = 'koreisha-backup-' . date('Ymd-His') . '-'
            . bin2hex(random_bytes(6)) . '.sql';
        $rutaFinal = $directorio . DIRECTORY_SEPARATOR . $nombreArchivo;
        $rutaTemporal = $rutaFinal . '.tmp';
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

            if (!rename($rutaTemporal, $rutaFinal)) {
                throw new RuntimeException('No se pudo finalizar el archivo de copia de seguridad.');
            }

            $rutaDisponible = $rutaFinal;
            $claveCifrado = (string) getenv('KOREISHA_BACKUP_KEY');
            if ($claveCifrado !== '') {
                $rutaDisponible = $this->cifrar($rutaFinal, $claveCifrado);
            }

            $checksum = hash_file('sha256', $rutaDisponible);
            if (!is_string($checksum)) {
                throw new RuntimeException('No se pudo calcular el checksum de la copia.');
            }
            $this->aplicarRetencion();

            $nombreDisponible = basename($rutaDisponible);
            $ubicacion = 'assets/backups/' . $nombreDisponible;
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
                'bytes' => filesize($rutaDisponible)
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
            if (is_file($rutaFinal)) {
                unlink($rutaFinal);
            }

            throw $e;
        }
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

    private function cifrar(string $rutaSql, string $claveConfigurada): string
    {
        if (!function_exists('openssl_encrypt')) {
            throw new RuntimeException('La extensión OpenSSL es necesaria para cifrar copias.');
        }

        $contenido = file_get_contents($rutaSql);
        if ($contenido === false) {
            throw new RuntimeException('No se pudo leer el archivo SQL antes de cifrarlo.');
        }

        $clave = hash('sha256', $claveConfigurada, true);
        $iv = random_bytes(16);
        $cifrado = openssl_encrypt(
            $contenido,
            'AES-256-CBC',
            $clave,
            OPENSSL_RAW_DATA,
            $iv
        );
        if ($cifrado === false) {
            throw new RuntimeException('No se pudo cifrar la copia de seguridad.');
        }

        $rutaCifrada = $rutaSql . '.enc';
        $archivo = $iv . hash_hmac('sha256', $iv . $cifrado, $clave, true) . $cifrado;
        if (file_put_contents($rutaCifrada, $archivo, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo guardar la copia cifrada.');
        }
        unlink($rutaSql);
        return $rutaCifrada;
    }

    private function aplicarRetencion(): void
    {
        $directorio = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets'
            . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($directorio)) {
            return;
        }

        $limite = time() - (30 * 24 * 60 * 60);
        $archivos = array_merge(
            glob($directorio . DIRECTORY_SEPARATOR . 'koreisha-backup-*.sql') ?: [],
            glob($directorio . DIRECTORY_SEPARATOR . 'koreisha-backup-*.sql.enc') ?: []
        );
        foreach ($archivos as $ruta) {
            if (is_file($ruta) && filemtime($ruta) !== false && filemtime($ruta) < $limite) {
                unlink($ruta);
            }
        }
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
