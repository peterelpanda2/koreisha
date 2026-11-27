<?php

$escape = static fn($valor): string => htmlspecialchars(
    (string) $valor,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($tipo) ?></title>
    <link rel="stylesheet" href="<?= $escape($hojaEstilos) ?>">
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
<main class="report mx-auto my-4 w-[calc(100%-1.25rem)] max-w-6xl px-0 sm:my-8 sm:w-[calc(100%-2.5rem)]">
    <header class="hero flex flex-col gap-3 rounded-t-2xl bg-emerald-950 px-4 py-5 text-white sm:flex-row sm:items-center sm:px-8">
        <img class="logo h-14 w-14 rounded-xl bg-white object-contain p-1" src="<?= $escape($logoDataUri) ?>" alt="Logotipo de Koreisha">
        <div>
            <div class="brand text-xs font-bold tracking-widest text-emerald-100">KOREISHA · GESTIÓN RESIDENCIAL</div>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-white"><?= $escape($tipo) ?></h1>
        </div>
    </header>
    <div class="meta grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-4">
        <div class="meta-card rounded-lg bg-white p-3">
            <span class="meta-label">Fecha de generación</span>
            <span class="meta-value"><?= $escape($generado) ?></span>
        </div>
        <div class="meta-card rounded-lg bg-white p-3">
            <span class="meta-label">Residentes</span>
            <span class="meta-value"><?= count($residentes) ?></span>
        </div>
        <?php if ($informeGeneral): ?>
            <div class="meta-card rounded-lg bg-white p-3">
                <span class="meta-label">Incidencias del periodo</span>
                <span class="meta-value"><?= count($incidencias) ?></span>
            </div>
            <div class="meta-card rounded-lg bg-white p-3">
                <span class="meta-label">Tareas del periodo</span>
                <span class="meta-value"><?= count($tareas) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($descripcion !== ''): ?>
        <div class="description"><?= nl2br($escape($descripcion)) ?></div>
    <?php endif; ?>

    <section class="section mt-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <h2 class="mb-1 text-xl font-bold text-emerald-950">Residentes</h2>
        <p class="hint mb-3 text-sm text-slate-500">Listado actual de residentes.</p>
        <div class="table-wrap w-full overflow-x-auto rounded-lg border border-slate-200">
            <table class="w-full border-collapse">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Apellidos</th>
                    <th>DNI</th>
                    <th>Fecha de ingreso</th>
                    <th>Estado</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($residentes as $residente): ?>
                    <tr>
                        <td><?= $escape($residente['id_residente']) ?></td>
                        <td><?= $escape($residente['nombre']) ?></td>
                        <td><?= $escape($residente['apellidos']) ?></td>
                        <td><?= $escape($residente['dni']) ?></td>
                        <td><?= $escape($residente['fecha_ingreso']) ?></td>
                        <td><?= $escape($residente['estado']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($residentes === []): ?>
                    <tr><td class="empty" colspan="6">No hay residentes.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php if ($informeGeneral): ?>
        <section class="section mt-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h2 class="mb-1 text-xl font-bold text-emerald-950">Incidencias recientes</h2>
            <p class="hint mb-3 text-sm text-slate-500">Registradas en el periodo seleccionado.</p>
            <div class="table-wrap w-full overflow-x-auto rounded-lg border border-slate-200">
                <table class="w-full border-collapse">
                    <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Residente</th>
                        <th>Tipo</th>
                        <th>Gravedad</th>
                        <th>Descripción</th>
                        <th>Estado</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($incidencias as $incidencia): ?>
                        <tr>
                            <td><?= $escape($incidencia['fecha']) ?></td>
                            <td><?= $escape(trim($incidencia['residente_nombre'] . ' ' . $incidencia['residente_apellidos'])) ?></td>
                            <td><?= $escape($incidencia['tipo']) ?></td>
                            <td><?= $escape($incidencia['gravedad']) ?></td>
                            <td><?= $escape($incidencia['descripcion']) ?></td>
                            <td><?= $escape($incidencia['estado']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($incidencias === []): ?>
                        <tr><td class="empty" colspan="6">No hay incidencias en este periodo.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($informeGeneral || $informeTurno): ?>
        <section class="section mt-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h2 class="mb-1 text-xl font-bold text-emerald-950"><?= $informeTurno ? 'Tareas del turno ' . $escape($turno) : 'Tareas recientes' ?></h2>
            <p class="hint mb-3 text-sm text-slate-500"><?= $informeTurno ? 'Tareas filtradas por turno y periodo.' : 'Programadas en el periodo seleccionado.' ?></p>
            <div class="table-wrap w-full overflow-x-auto rounded-lg border border-slate-200">
                <table class="w-full border-collapse">
                    <thead>
                    <tr>
                        <th>Fecha programada</th>
                        <th>Turno</th>
                        <th>Residente</th>
                        <th>Tarea</th>
                        <th>Prioridad</th>
                        <th>Estado</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($tareas as $tarea): ?>
                        <tr>
                            <td><?= $escape($tarea['fecha_programada']) ?></td>
                            <td><?= $escape($tarea['turno']) ?></td>
                            <td><?= $escape(trim($tarea['residente_nombre'] . ' ' . $tarea['residente_apellidos'])) ?></td>
                            <td><?= $escape($tarea['descripcion']) ?></td>
                            <td><?= $escape($tarea['prioridad']) ?></td>
                            <td><?= $escape($tarea['estado']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($tareas === []): ?>
                        <tr><td class="empty" colspan="6">No hay tareas en este periodo.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($informeMedicacion): ?>
        <section class="section mt-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h2 class="mb-1 text-xl font-bold text-emerald-950">Prescripciones y administración de medicación</h2>
            <div class="table-wrap w-full overflow-x-auto rounded-lg border border-slate-200">
                <table class="w-full border-collapse">
                    <thead><tr><th>Residente</th><th>Medicamento</th><th>Dosis</th><th>Frecuencia</th><th>Fecha/hora</th><th>Estado</th><th>Observaciones</th></tr></thead>
                    <tbody>
                    <?php foreach ($medicaciones as $medicacion): ?>
                        <tr>
                            <td><?= $escape(trim($medicacion['residente_nombre'] . ' ' . $medicacion['residente_apellidos'])) ?></td>
                            <td><?= $escape($medicacion['medicamento']) ?></td>
                            <td><?= $escape($medicacion['dosis']) ?></td>
                            <td><?= $escape($medicacion['frecuencia']) ?></td>
                            <td><?= $escape($medicacion['fecha_hora'] ?? 'Sin administración registrada') ?></td>
                            <td><?= $escape($medicacion['estado_administracion'] ?? 'Prescrita') ?></td>
                            <td><?= $escape($medicacion['observaciones']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($medicaciones === []): ?>
                        <tr><td class="empty" colspan="7">No hay registros de medicación en este periodo.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <footer class="mt-5 py-5 text-center text-xs text-slate-500">Koreisha · Informe generado automáticamente</footer>
</main>
</body>
</html>
