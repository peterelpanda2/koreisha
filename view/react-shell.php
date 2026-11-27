<?php

$manifestPath = dirname(__DIR__) . '/assets/react/manifest.json';
$manifestContents = is_file($manifestPath) ? file_get_contents($manifestPath) : false;
$manifest = $manifestContents === false ? null : json_decode($manifestContents, true);
$entry = is_array($manifest) ? ($manifest['index.html'] ?? null) : null;

if (!is_array($entry) || empty($entry['file'])) {
    http_response_code(503);
    error_log('No se encuentra el bundle React. Ejecuta npm run react:build.');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'La interfaz React todavía no está compilada.';
    return;
}

$assetPrefix = 'assets/react/';
$stylesheetPaths = is_array($entry['css'] ?? null) ? $entry['css'] : [];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#153d35">
    <title>Koreisha | Gestión residencial</title>
    <?php foreach ($stylesheetPaths as $stylesheet): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($assetPrefix . $stylesheet, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
</head>
<body class="min-h-screen bg-[#f4f7f5] font-sans text-[#23332f] antialiased">
    <div id="root"></div>
    <script type="module" src="<?= htmlspecialchars($assetPrefix . $entry['file'], ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
