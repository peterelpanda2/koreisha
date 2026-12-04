<?php

require_once __DIR__ . '/BaseModel.php';

class Informe extends BaseModel
{
    private const FORMATS = [
        'PDF' => ['extension' => 'pdf', 'mime' => 'application/pdf'],
        'CSV' => ['extension' => 'csv', 'mime' => 'text/csv; charset=utf-8'],
        'HTML' => ['extension' => 'html', 'mime' => 'text/html; charset=utf-8']
    ];

    public function obtenerTodos(): array
    {
        $consulta = $this->db->query(
            'SELECT i.*, u.nombre_usuario
             FROM informes i
             INNER JOIN usuarios u ON u.id_usuario = i.id_usuario
             ORDER BY i.fecha_generacion DESC'
        );

        return $consulta->fetchAll();
    }

    public function crear(int $usuarioId, array $datos): array
    {
        $formato = strtoupper(trim((string) ($datos['formato'] ?? '')));
        if (!isset(self::FORMATS[$formato])) {
            throw new InvalidArgumentException('Formato no válido. Selecciona PDF, CSV o HTML.');
        }

        $tipo = trim((string) ($datos['tipo'] ?? ''));
        if ($tipo === '') {
            throw new InvalidArgumentException('El título del informe es obligatorio.');
        }

        $descripcion = trim((string) ($datos['descripcion'] ?? ''));
        $generado = date('Y-m-d H:i:s');
        $idResidente = filter_var($datos['id_residente'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $desde = $this->normalizarFecha($datos['desde'] ?? null);
        $hasta = $this->normalizarFecha($datos['hasta'] ?? null);
        if ($desde !== null && $hasta !== null && $desde > $hasta) {
            throw new InvalidArgumentException('La fecha inicial no puede ser posterior a la fecha final.');
        }
        $residentes = $this->obtenerDatosResidentes($idResidente);
        $informeGeneral = strtolower($tipo) === 'informe general';
        $informeTurno = strtolower($tipo) === 'informe por turno';
        $informeMedicacion = strtolower($tipo) === 'informe de medicación';
        $turno = trim((string) ($datos['turno'] ?? ''));
        if ($informeTurno && !in_array($turno, ['Mañana', 'Tarde', 'Noche'], true)) {
            throw new InvalidArgumentException('Selecciona un turno válido para el informe.');
        }
        $incidencias = $informeGeneral ? $this->obtenerIncidencias($idResidente, $desde, $hasta) : [];
        $tareas = ($informeGeneral || $informeTurno)
            ? $this->obtenerTareas($idResidente, $desde, $hasta, $informeTurno ? $turno : null)
            : [];
        $medicaciones = $informeMedicacion
            ? $this->obtenerMedicaciones($idResidente, $desde, $hasta)
            : [];
        $logoJpeg = $formato === 'CSV' ? '' : $this->obtenerLogoJpeg();
        $contenido = $this->generarContenido(
            $formato,
            $tipo,
            $descripcion,
            $generado,
            $residentes,
            $incidencias,
            $tareas,
            $medicaciones,
            $turno,
            $logoJpeg
        );

        $directorio = $this->directorioInformes();
        if (!is_dir($directorio) && !mkdir($directorio, 0750, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo crear el directorio de informes.');
        }
        if (!is_writable($directorio)) {
            throw new RuntimeException('El servidor no tiene permiso para escribir en assets/reports.');
        }

        $nombreArchivo = 'koreisha-report-' . date('Ymd-His') . '-'
            . bin2hex(random_bytes(6)) . '.' . self::FORMATS[$formato]['extension'];
        $rutaFinal = $directorio . DIRECTORY_SEPARATOR . $nombreArchivo;
        $bytes = file_put_contents($rutaFinal, $contenido, LOCK_EX);
        if ($bytes === false || $bytes !== strlen($contenido)) {
            if (is_file($rutaFinal)) {
                unlink($rutaFinal);
            }
            throw new RuntimeException('No se pudo guardar el archivo del informe.');
        }

        try {
            $consulta = $this->db->prepare(
                'INSERT INTO informes
                    (id_usuario, tipo, fecha_generacion, formato, descripcion, archivo, filtros)
                    VALUES (:id_usuario, :tipo, :fecha_generacion, :formato, :descripcion, :archivo, :filtros)'
            );
            $consulta->execute([
                ':id_usuario' => $usuarioId,
                ':tipo' => $tipo,
                ':fecha_generacion' => $generado,
                ':formato' => $formato,
                ':descripcion' => $descripcion !== '' ? $descripcion : null,
                ':archivo' => $nombreArchivo,
                ':filtros' => json_encode([
                    'id_residente' => $idResidente,
                    'desde' => $desde,
                    'hasta' => $hasta,
                    'turno' => $informeTurno ? $turno : null
                ], JSON_UNESCAPED_UNICODE)
            ]);
            $idInforme = (int) $this->db->lastInsertId();
            $this->registrarAuditoria('INSERT', 'informes', $idInforme, 'Generación de informe filtrado.');
        } catch (Throwable $e) {
            if (is_file($rutaFinal)) {
                unlink($rutaFinal);
            }
            throw $e;
        }

        return [
            'id_informe' => (int) $this->db->lastInsertId(),
            'archivo' => $nombreArchivo,
            'formato' => $formato,
            'bytes' => $bytes
        ];
    }

    public function obtenerArchivo(int $idInforme): ?array
    {
        $consulta = $this->db->prepare(
            'SELECT archivo, formato, tipo FROM informes WHERE id_informe = :id_informe LIMIT 1'
        );
        $consulta->execute([':id_informe' => $idInforme]);
        $informe = $consulta->fetch();

        if (!$informe
            || !isset(self::FORMATS[$informe['formato']])
            || !preg_match('/^koreisha-report-[0-9]{8}-[0-9]{6}-[a-f0-9]{12}\.(pdf|csv|html)$/', (string) $informe['archivo'])) {
            return null;
        }

        return [
            'ruta' => $this->directorioInformes() . DIRECTORY_SEPARATOR . $informe['archivo'],
            'nombre' => $informe['archivo'],
            'mime' => self::FORMATS[$informe['formato']]['mime'],
            'tipo' => $informe['tipo']
        ];
    }

    private function normalizarFecha($fecha): ?string
    {
        $fecha = trim((string) ($fecha ?? ''));
        if ($fecha === '') {
            return null;
        }
        $valor = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $errores = \DateTimeImmutable::getLastErrors();
        if (!$valor || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))) {
            throw new InvalidArgumentException('Formato de fecha no válido.');
        }
        return $valor->format('Y-m-d');
    }

    private function directorioInformes(): string
    {
        $configurado = trim((string) getenv('KOREISHA_REPORT_DIR'));
        if ($configurado !== '') {
            return rtrim($configurado, '/\\');
        }

        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets'
            . DIRECTORY_SEPARATOR . 'reports';
    }

    private function obtenerDatosResidentes(?int $idResidente): array
    {
        $sql = 'SELECT id_residente, nombre, apellidos, dni, fecha_ingreso, estado
                FROM residentes';
        $parametros = [];
        if ($idResidente !== null) {
            $sql .= ' WHERE id_residente = :id_residente';
            $parametros[':id_residente'] = $idResidente;
        }
        $sql .= ' ORDER BY apellidos, nombre';
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    private function obtenerIncidencias(?int $idResidente, ?string $desde, ?string $hasta): array
    {
        $condiciones = [];
        $parametros = [];
        if ($idResidente !== null) {
            $condiciones[] = 'i.id_residente = :id_residente';
            $parametros[':id_residente'] = $idResidente;
        }
        if ($desde !== null) {
            $condiciones[] = 'i.fecha >= :desde';
            $parametros[':desde'] = $desde . ' 00:00:00';
        }
        if ($hasta !== null) {
            $condiciones[] = 'i.fecha <= :hasta';
            $parametros[':hasta'] = $hasta . ' 23:59:59';
        }
        if ($desde === null && $hasta === null) {
            $condiciones[] = 'i.fecha >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
            $condiciones[] = 'i.fecha <= NOW()';
        }
        $sql = 'SELECT i.id_incidencia, i.fecha, i.tipo, i.descripcion, i.gravedad, i.estado,
                       r.nombre AS residente_nombre, r.apellidos AS residente_apellidos
                FROM incidencias i
                INNER JOIN residentes r ON r.id_residente = i.id_residente';
        if ($condiciones !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $condiciones);
        }
        $sql .= ' ORDER BY i.fecha DESC';
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    private function obtenerTareas(?int $idResidente, ?string $desde, ?string $hasta, ?string $turno = null): array
    {
        $condiciones = [];
        $parametros = [];
        if ($idResidente !== null) {
            $condiciones[] = 'pc.id_residente = :id_residente';
            $parametros[':id_residente'] = $idResidente;
        }
        if ($desde !== null) {
            $condiciones[] = 't.fecha_programada >= :desde';
            $parametros[':desde'] = $desde . ' 00:00:00';
        }
        if ($hasta !== null) {
            $condiciones[] = 't.fecha_programada <= :hasta';
            $parametros[':hasta'] = $hasta . ' 23:59:59';
        }
        if ($turno !== null) {
            $condiciones[] = 't.turno = :turno';
            $parametros[':turno'] = $turno;
        }
        if ($desde === null && $hasta === null) {
            $condiciones[] = 't.fecha_programada >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
            $condiciones[] = 't.fecha_programada <= NOW()';
        }
        $sql = 'SELECT t.id_tarea, t.descripcion, t.fecha_programada, t.turno, t.prioridad, t.estado,
                       r.nombre AS residente_nombre, r.apellidos AS residente_apellidos
                FROM tareas t
                INNER JOIN planes_cuidados pc ON pc.id_plan = t.id_plan
                INNER JOIN residentes r ON r.id_residente = pc.id_residente';
        if ($condiciones !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $condiciones);
        }
        $sql .= ' ORDER BY t.fecha_programada DESC';
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    private function obtenerMedicaciones(?int $idResidente, ?string $desde, ?string $hasta): array
    {
        $condiciones = [];
        $parametros = [];
        if ($idResidente !== null) {
            $condiciones[] = 'hs.id_residente = :id_residente';
            $parametros[':id_residente'] = $idResidente;
        }
        if ($desde !== null) {
            $condiciones[] = '(a.fecha_hora >= :desde OR a.id_administracion IS NULL)';
            $parametros[':desde'] = $desde . ' 00:00:00';
        }
        if ($hasta !== null) {
            $condiciones[] = '(a.fecha_hora <= :hasta OR a.id_administracion IS NULL)';
            $parametros[':hasta'] = $hasta . ' 23:59:59';
        }
        $sql = 'SELECT r.nombre AS residente_nombre, r.apellidos AS residente_apellidos,
                       m.nombre AS medicamento, m.dosis, m.frecuencia, m.fecha_inicio,
                       m.fecha_fin, a.fecha_hora, a.estado AS estado_administracion,
                       a.observaciones
                FROM medicaciones m
                INNER JOIN historias_sanitarias hs ON hs.id_historia = m.id_historia
                INNER JOIN residentes r ON r.id_residente = hs.id_residente
                LEFT JOIN administraciones_medicacion a ON a.id_medicacion = m.id_medicacion';
        if ($condiciones !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $condiciones);
        }
        $sql .= ' ORDER BY a.fecha_hora DESC, r.apellidos, r.nombre';
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    private function obtenerLogoJpeg(): string
    {
        $ruta = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets'
            . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'koreisha-logo.jpg';
        $contenido = is_readable($ruta) ? file_get_contents($ruta) : false;
        $informacion = $contenido === false ? false : getimagesizefromstring($contenido);

        if ($contenido === false || $informacion === false || $informacion[2] !== IMAGETYPE_JPEG) {
            throw new RuntimeException('No se pudo leer el logo JPEG de Koreisha para el informe.');
        }

        return $contenido;
    }

    private function generarContenido(
        string $formato,
        string $tipo,
        string $descripcion,
        string $generado,
        array $residentes,
        array $incidencias,
        array $tareas,
        array $medicaciones,
        string $turno,
        string $logoJpeg
    ): string {
        if ($formato === 'CSV') {
            return $this->generarCsv($tipo, $descripcion, $generado, $residentes, $incidencias, $tareas, $medicaciones, $turno);
        }
        if ($formato === 'HTML') {
            return $this->generarHtml($tipo, $descripcion, $generado, $residentes, $incidencias, $tareas, $medicaciones, $turno, $logoJpeg);
        }

        return $this->generarPdf($tipo, $descripcion, $generado, $residentes, $incidencias, $tareas, $medicaciones, $turno, $logoJpeg);
    }

    private function generarCsv(
        string $tipo,
        string $descripcion,
        string $generado,
        array $residentes,
        array $incidencias,
        array $tareas,
        array $medicaciones,
        string $turno
    ): string {
        $salida = fopen('php://temp', 'w+b');
        if ($salida === false) {
            throw new RuntimeException('No se pudo preparar el contenido CSV.');
        }

        fwrite($salida, "\xEF\xBB\xBF");
        $this->escribirFilaCsv($salida, ['Informe', $tipo]);
        $this->escribirFilaCsv($salida, ['Fecha de generación', $generado]);
        $this->escribirFilaCsv($salida, ['Descripción', $descripcion]);
        $this->escribirFilaCsv($salida, ['Total de residentes', (string) count($residentes)]);
        $this->escribirFilaCsv($salida, []);
        $this->escribirFilaCsv($salida, ['ID', 'Nombre', 'Apellidos', 'DNI', 'Fecha de ingreso', 'Estado']);

        foreach ($residentes as $residente) {
            $this->escribirFilaCsv($salida, [
                $residente['id_residente'],
                $residente['nombre'],
                $residente['apellidos'],
                $residente['dni'],
                $residente['fecha_ingreso'],
                $residente['estado']
            ]);
        }

        if (strtolower($tipo) === 'informe general') {
            $this->escribirFilaCsv($salida, []);
            $this->escribirFilaCsv($salida, ['Incidencias del periodo seleccionado']);
            $this->escribirFilaCsv($salida, ['ID', 'Fecha', 'Residente', 'Tipo', 'Gravedad', 'Descripción', 'Estado']);
            foreach ($incidencias as $incidencia) {
                $this->escribirFilaCsv($salida, [
                    $incidencia['id_incidencia'],
                    $incidencia['fecha'],
                    trim($incidencia['residente_nombre'] . ' ' . $incidencia['residente_apellidos']),
                    $incidencia['tipo'],
                    $incidencia['gravedad'],
                    $incidencia['descripcion'],
                    $incidencia['estado']
                ]);
            }
        }

        if (in_array(strtolower($tipo), ['informe general', 'informe por turno'], true)) {
            $this->escribirFilaCsv($salida, []);
            $this->escribirFilaCsv($salida, [strtolower($tipo) === 'informe por turno' ? 'Tareas del turno ' . $turno : 'Tareas del periodo seleccionado']);
            $this->escribirFilaCsv($salida, ['ID', 'Fecha programada', 'Turno', 'Residente', 'Tarea', 'Prioridad', 'Estado']);
            foreach ($tareas as $tarea) {
                $this->escribirFilaCsv($salida, [
                    $tarea['id_tarea'],
                    $tarea['fecha_programada'],
                    $tarea['turno'],
                    trim($tarea['residente_nombre'] . ' ' . $tarea['residente_apellidos']),
                    $tarea['descripcion'],
                    $tarea['prioridad'],
                    $tarea['estado']
                ]);
            }
        }
        if (strtolower($tipo) === 'informe de medicación') {
            $this->escribirFilaCsv($salida, []);
            $this->escribirFilaCsv($salida, ['Administración de medicación']);
            $this->escribirFilaCsv($salida, ['Residente', 'Medicamento', 'Dosis', 'Frecuencia', 'Fecha administración', 'Estado', 'Observaciones']);
            foreach ($medicaciones as $medicacion) {
                $this->escribirFilaCsv($salida, [
                    trim($medicacion['residente_nombre'] . ' ' . $medicacion['residente_apellidos']),
                    $medicacion['medicamento'],
                    $medicacion['dosis'],
                    $medicacion['frecuencia'],
                    $medicacion['fecha_hora'] ?? 'Sin administración registrada',
                    $medicacion['estado_administracion'],
                    $medicacion['observaciones']
                ]);
            }
        }

        rewind($salida);
        $contenido = stream_get_contents($salida);
        fclose($salida);
        if ($contenido === false) {
            throw new RuntimeException('No se pudo leer el contenido CSV generado.');
        }

        return $contenido;
    }

    private function escribirFilaCsv($salida, array $campos): void
    {
        $camposSeguros = array_map(
            static function ($valor): string {
                $valor = (string) ($valor ?? '');
                if (preg_match('/^[\x00-\x20]*[=+\-@]/', $valor) === 1) {
                    return "'" . $valor;
                }

                return $valor;
            },
            $campos
        );

        if (fputcsv($salida, $camposSeguros, ';', '"', '\\') === false) {
            throw new RuntimeException('No se pudo escribir una fila del informe CSV.');
        }
    }

    private function generarHtml(
        string $tipo,
        string $descripcion,
        string $generado,
        array $residentes,
        array $incidencias,
        array $tareas,
        array $medicaciones,
        string $turno,
        string $logoJpeg
    ): string {
        $informeGeneral = strtolower($tipo) === 'informe general';
        $informeTurno = strtolower($tipo) === 'informe por turno';
        $informeMedicacion = strtolower($tipo) === 'informe de medicación';
        $hojaEstilos = $this->obtenerUrlEstilosInforme();
        $logoDataUri = 'data:image/jpeg;base64,' . base64_encode($logoJpeg);

        ob_start();
        try {
            require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'view'
                . DIRECTORY_SEPARATOR . 'informe_html.php';
            $contenido = ob_get_clean();
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        if ($contenido === false) {
            throw new RuntimeException('No se pudo renderizar la plantilla HTML del informe.');
        }

        return $contenido;
    }

    private function obtenerUrlEstilosInforme(): string
    {
        $rutaScript = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $directorioAplicacion = rtrim(dirname($rutaScript), '/.');
        $rutaEstilos = ($directorioAplicacion === '' ? '' : $directorioAplicacion) . '/styles/app.bundle.css';
        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));

        if ($host === '' || preg_match('/[\r\n\/\\\\]/', $host) === 1) {
            return '../../styles/report.css';
        }

        $httpsActivo = isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== ''
            && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $esquema = $httpsActivo ? 'https' : 'http';

        return $esquema . '://' . $host . $rutaEstilos;
    }

    private function generarPdf(
        string $tipo,
        string $descripcion,
        string $generado,
        array $residentes,
        array $incidencias,
        array $tareas,
        array $medicaciones,
        string $turno,
        string $logoJpeg
    ): string {
        $informeTurno = strtolower($tipo) === 'informe por turno';
        if (!function_exists('iconv')) {
            throw new RuntimeException('La extensión iconv es necesaria para crear PDF con caracteres españoles.');
        }

        $secciones = [[
            'titulo' => 'RESIDENTES',
            'etiquetas' => ['ID', 'Nombre', 'Apellidos', 'DNI', 'Ingreso', 'Estado'],
            'anchos' => [34, 98, 105, 78, 100, 88],
            'filas' => []
        ]];
        foreach ($residentes as $residente) {
            $secciones[0]['filas'][] = [
                (string) $residente['id_residente'],
                (string) $residente['nombre'],
                (string) $residente['apellidos'],
                (string) ($residente['dni'] ?? ''),
                (string) $residente['fecha_ingreso'],
                (string) $residente['estado']
            ];
        }

        if (strtolower($tipo) === 'informe general') {
            $secciones[] = [
                'titulo' => 'INCIDENCIAS DEL PERIODO',
                'etiquetas' => ['ID', 'Fecha', 'Residente', 'Tipo', 'Gravedad', 'Descripción'],
                'anchos' => [40, 80, 75, 60, 78, 170],
                'filas' => array_map(
                    static fn(array $incidencia): array => [
                        (string) $incidencia['id_incidencia'],
                        (string) $incidencia['fecha'],
                        trim($incidencia['residente_nombre'] . ' ' . $incidencia['residente_apellidos']),
                        (string) ($incidencia['tipo'] ?? ''),
                        (string) ($incidencia['gravedad'] ?? ''),
                        (string) $incidencia['descripcion']
                    ],
                    $incidencias
                )
            ];
        }
        if (in_array(strtolower($tipo), ['informe general', 'informe por turno'], true)) {
            $secciones[] = [
                'titulo' => strtolower($tipo) === 'informe por turno'
                    ? 'TAREAS DEL TURNO ' . strtoupper($turno)
                    : 'TAREAS DEL PERIODO',
                'etiquetas' => ['ID', 'Programada', 'Turno', 'Residente', 'Tarea', 'Prioridad', 'Estado'],
                'anchos' => [35, 75, 55, 75, 135, 62, 66],
                'filas' => array_map(
                    static fn(array $tarea): array => [
                        (string) $tarea['id_tarea'],
                        (string) $tarea['fecha_programada'],
                        (string) ($tarea['turno'] ?? ''),
                        trim($tarea['residente_nombre'] . ' ' . $tarea['residente_apellidos']),
                        (string) $tarea['descripcion'],
                        (string) ($tarea['prioridad'] ?? ''),
                        (string) ($tarea['estado'] ?? '')
                    ],
                    $tareas
                )
            ];
        }
        if (strtolower($tipo) === 'informe de medicación') {
            $secciones[] = [
                'titulo' => 'ADMINISTRACION DE MEDICACION',
                'etiquetas' => ['Residente', 'Medicamento', 'Dosis', 'Frecuencia', 'Fecha/hora', 'Estado'],
                'anchos' => [105, 95, 65, 75, 95, 68],
                'filas' => array_map(
                    static fn(array $medicacion): array => [
                        trim($medicacion['residente_nombre'] . ' ' . $medicacion['residente_apellidos']),
                        (string) $medicacion['medicamento'],
                        (string) ($medicacion['dosis'] ?? ''),
                        (string) ($medicacion['frecuencia'] ?? ''),
                        (string) ($medicacion['fecha_hora'] ?? 'Sin registro'),
                        (string) ($medicacion['estado_administracion'] ?? 'Prescrita')
                    ],
                    $medicaciones
                )
            ];
        }

        $filasPorPagina = 22;
        $paginas = [];
        foreach ($secciones as $seccion) {
            $filasSeccion = array_map(
                function (array $fila) use ($seccion): array {
                    return array_map(
                        fn(string $valor, int $indice): string => $this->limitarTextoPdf(
                            $valor,
                            max(4, (int) floor(($seccion['anchos'][$indice] - 12) / 4.2))
                        ),
                        $fila,
                        array_keys($fila)
                    );
                },
                $seccion['filas']
            );
            $filasPagina = array_chunk($filasSeccion, $filasPorPagina);
            if ($filasPagina === []) {
                $filasPagina = [[]];
            }
            foreach ($filasPagina as $filas) {
                $paginas[] = ['seccion' => $seccion, 'filas' => $filas];
            }
        }

        $imagen = getimagesizefromstring($logoJpeg);
        if ($imagen === false || $imagen[2] !== IMAGETYPE_JPEG) {
            throw new RuntimeException('El logo no tiene un formato JPEG válido para el PDF.');
        }

        $objetos = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /XObject /Subtype /Image /Width ' . $imagen[0]
                . ' /Height ' . $imagen[1] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8'
                . ' /Filter /DCTDecode /Length ' . strlen($logoJpeg) . " >>\nstream\n"
                . $logoJpeg . "\nendstream",
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'
        ];
        $pageObjectIds = [];
        $nextObjectId = 6;

        foreach ($paginas as $_) {
            $pageObjectIds[] = $nextObjectId;
            $nextObjectId += 2;
        }

        $hijos = implode(' ', array_map(static fn(int $id): string => $id . ' 0 R', $pageObjectIds));
        $objetos[2] = '<< /Type /Pages /Kids [' . $hijos . '] /Count ' . count($paginas) . ' >>';

        foreach ($paginas as $indice => $pagina) {
            $pageId = $pageObjectIds[$indice];
            $contentId = $pageId + 1;
            $comandos = [];
            $seccion = $pagina['seccion'];
            $filasPagina = $pagina['filas'];

            $comandos[] = $this->rectanguloPdf(0, 748, 595, 94, [21, 61, 53]);
            $comandos[] = 'q 42 0 0 46 40 772 cm /Logo Do Q';
            $comandos[] = $this->textoPdf('Koreisha', 96, 807, 23, [255, 255, 255], true);
            $comandos[] = $this->textoPdf('GESTION RESIDENCIAL', 98, 787, 8, [206, 230, 219], true);
            $comandos[] = $this->textoPdf($this->limitarTextoPdf($tipo, 62), 40, 758, 14, [255, 255, 255], true);

            $comandos[] = $this->rectanguloPdf(40, 674, 515, 57, [228, 241, 235]);
            $comandos[] = $this->textoPdf('FECHA DE GENERACION', 53, 713, 7, [80, 105, 94], true);
            $comandos[] = $this->textoPdf($generado, 53, 696, 9, [35, 51, 47]);
            $comandos[] = $this->textoPdf('RESIDENTES', 270, 713, 7, [80, 105, 94], true);
            $comandos[] = $this->textoPdf((string) count($residentes), 270, 694, 14, [21, 61, 53], true);
            if (strtolower($tipo) === 'informe general') {
                $comandos[] = $this->textoPdf('INCIDENCIAS / TAREAS', 390, 713, 7, [80, 105, 94], true);
                $comandos[] = $this->textoPdf(count($incidencias) . ' / ' . count($tareas), 390, 694, 14, [21, 61, 53], true);
            }

            $comandos[] = $this->textoPdf($this->limitarTextoPdf($seccion['titulo'], 70), 46, 649, 10, [21, 61, 53], true);
            if ($descripcion !== '' && $indice === 0) {
                $comandos[] = $this->textoPdf(
                    'Nota: ' . $this->limitarTextoPdf($descripcion, 84),
                    46,
                    634,
                    7,
                    [80, 105, 94]
                );
            }

            $x = 46;
            $top = 620;
            $altoCabecera = 27;
            $altoFila = 22;
            $anchosColumnas = $seccion['anchos'];
            $anchoTabla = array_sum($anchosColumnas);
            $comandos[] = $this->rectanguloPdf($x, $top - $altoCabecera, $anchoTabla, $altoCabecera, [40, 113, 95]);
            $posicionX = $x;
            foreach ($seccion['etiquetas'] as $columna => $etiqueta) {
                $comandos[] = $this->textoPdf(
                    $this->limitarTextoPdf($etiqueta, max(5, (int) floor(($anchosColumnas[$columna] - 8) / 4))),
                    $posicionX + 5,
                    $top - 18,
                    7,
                    [255, 255, 255],
                    true
                );
                $posicionX += $anchosColumnas[$columna];
            }

            foreach ($filasPagina as $indiceFila => $fila) {
                $y = $top - $altoCabecera - (($indiceFila + 1) * $altoFila);
                $colorFondo = $indiceFila % 2 === 0 ? [248, 251, 249] : [255, 255, 255];
                $comandos[] = $this->rectanguloPdf($x, $y, $anchoTabla, $altoFila, $colorFondo);
                $comandos[] = $this->lineaPdf($x, $y, $x + $anchoTabla, $y, [220, 229, 224]);
                $posicionX = $x;

                foreach ($fila as $columna => $valor) {
                    $comandos[] = $this->textoPdf($valor, $posicionX + 5, $y + 8, 7, [35, 51, 47]);
                    $posicionX += $anchosColumnas[$columna];
                }
            }
            if ($filasPagina === []) {
                $comandos[] = $this->textoPdf('Sin registros en esta seccion.', 53, $top - $altoCabecera - 16, 8, [100, 115, 110]);
            }

            $comandos[] = $this->lineaPdf(40, 57, 555, 57, [220, 229, 224]);
            $comandos[] = $this->textoPdf('Koreisha  |  Documento generado por el sistema', 40, 39, 8, [100, 115, 110]);
            $comandos[] = $this->textoPdf(
                'Pagina ' . ($indice + 1) . ' de ' . count($paginas),
                494,
                39,
                8,
                [100, 115, 110]
            );

            $stream = implode("\n", $comandos) . "\n";
            $objetos[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources'
                . ' << /Font << /F1 4 0 R /F2 5 0 R >> /XObject << /Logo 3 0 R >> >>'
                . ' /Contents ' . $contentId . ' 0 R >>';
            $objetos[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
        }

        ksort($objetos);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objetos as $id => $objeto) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $objeto . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $cantidadObjetos = max(array_keys($objetos)) + 1;
        $pdf .= "xref\n0 " . $cantidadObjetos . "\n0000000000 65535 f \n";
        for ($id = 1; $id < $cantidadObjetos; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $pdf .= "trailer\n<< /Size " . $cantidadObjetos . " /Root 1 0 R >>\n"
            . "startxref\n" . $xrefOffset . "\n%%EOF\n";

        return $pdf;
    }

    private function limitarTextoPdf(string $texto, int $maximo): string
    {
        $texto = preg_replace('/\s+/', ' ', trim($texto)) ?? '';
        $convertido = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $texto);
        if ($convertido === false) {
            $convertido = preg_replace('/[^\x20-\x7E]/', '?', $texto) ?? '';
        }

        if (strlen($convertido) > $maximo) {
            $convertido = substr($convertido, 0, max(0, $maximo - 3)) . '...';
        }

        return $convertido;
    }

    private function textoPdf(string $texto, int $x, int $y, int $tamano, array $color, bool $negrita = false): string
    {
        $texto = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $texto);
        $fuente = $negrita ? 'F2' : 'F1';
        return sprintf(
            "BT /%s %d Tf %s rg %d %d Td (%s) Tj ET",
            $fuente,
            $tamano,
            $this->colorPdf($color),
            $x,
            $y,
            $texto
        );
    }

    private function rectanguloPdf(int $x, int $y, int $ancho, int $alto, array $color): string
    {
        return sprintf(
            "%s rg %d %d %d %d re f",
            $this->colorPdf($color),
            $x,
            $y,
            $ancho,
            $alto
        );
    }

    private function lineaPdf(int $x1, int $y1, int $x2, int $y2, array $color): string
    {
        return sprintf(
            "%s RG 0.5 w %d %d m %d %d l S",
            $this->colorPdf($color),
            $x1,
            $y1,
            $x2,
            $y2
        );
    }

    private function colorPdf(array $color): string
    {
        return implode(' ', array_map(static fn(int $canal): string => number_format($canal / 255, 3, '.', ''), $color));
    }
}
