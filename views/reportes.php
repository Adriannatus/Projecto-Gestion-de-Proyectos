<?php
require_once __DIR__ . '/../controller/acceso_proyectos.php';

$ruta = __DIR__ . '/../data/proyectos.json';
$proyectos = is_readable($ruta) ? json_decode(file_get_contents($ruta), true) : [];
$proyectos = is_array($proyectos) ? $proyectos : [];
$proyectos = filtrarProyectosVisibles($proyectos);

$id = (string) ($_GET['id'] ?? '');
$proyecto = null;
foreach ($proyectos as $p) {
    if (is_array($p) && (string) ($p['id'] ?? '') === $id) {
        $proyecto = $p;
        break;
    }
}

$escapar = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$urlInicio = (isset($_SESSION['tipo']) && (string) $_SESSION['tipo'] === '0') ? 'liderindex.php' : 'seguidorindex.php';

// Métricas (solo si hay proyecto seleccionado)
$tareas = [];
$totalTareas = 0; $completadas = 0; $pendientes = 0;
$horasTotal = 0.0; $horasCumplidas = 0.0; $horasPendientes = 0.0; $avance = 0.0;

if ($proyecto !== null) {
    $tareas = isset($proyecto['tareas']) && is_array($proyecto['tareas']) ? $proyecto['tareas'] : [];
    $totalTareas = count($tareas);
    foreach ($tareas as $t) {
        if (!is_array($t)) continue;
        $h = is_numeric($t['timeslap'] ?? null) ? (float) $t['timeslap'] : 0.0;
        $horasTotal += $h;
        if (filter_var($t['status'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $completadas++;
            $horasCumplidas += $h;
        }
    }
    $pendientes = $totalTareas - $completadas;
    $horasPendientes = max(0.0, $horasTotal - $horasCumplidas);
    $avance = $horasTotal > 0 ? round(($horasCumplidas / $horasTotal) * 100, 1) : 0.0;
}

$hoy = date('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reportes - GPE</title>
<link rel="stylesheet" href="../public/styles.css?v=202610051826">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<?php if ($proyecto !== null): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<?php endif; ?>
<style>
.rep-wrap { max-width: 900px; margin: 0 auto; }
.rep-head h1 { color: #ff6b00; font-size: 1.8rem; margin: 0 0 .3rem; }
.rep-head .meta { color: #6c757d; font-size: .9rem; }
.kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: .75rem; margin: 1rem 0 1.5rem; }
.kpi-card { background: #f8f9fa; border: 1px solid #e3e7ec; border-left: 4px solid #ff6b00; border-radius: 10px; padding: .75rem 1rem; }
.kpi-card strong { display: block; font-size: 1.4rem; color: #212529; }
.kpi-card span { font-size: .75rem; color: #6c757d; text-transform: uppercase; }
.charts-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem; }
.chart-box { background: #f8f9fa; border: 1px solid #e3e7ec; border-radius: 12px; padding: 1rem; }
.chart-box h5 { margin: 0 0 .5rem; font-size: 1rem; }
.chart-box .canvas-holder { position: relative; height: 240px; }
.table-wrap { border: 1px solid #e3e7ec; border-radius: 12px; overflow: hidden; }
.table-wrap table { width: 100%; border-collapse: collapse; font-size: .85rem; margin: 0; }
.table-wrap th, .table-wrap td { padding: .5rem .75rem; border-bottom: 1px solid #e3e7ec; text-align: left; }
.table-wrap th { background: #212529; color: #fff; }
.table-wrap tr:nth-child(even) td { background: #f8f9fa; }
.badge-done { color: #198754; font-weight: 600; }
.badge-pend { color: #ff6b00; font-weight: 600; }
@media (max-width: 768px) { .charts-row { grid-template-columns: 1fr; } }
.print-copyright { display: none; }
@media print {
    @page { size: A4 portrait; margin: 15mm; }
    header, .custom-sidebar, .no-print, body > footer { display: none !important; }
    html, body.bg-dark {
        display: block !important;
        min-height: 0 !important;
        background: #fff !important;
        color: #212529 !important;
    }
    .d-flex.dashboard-layout { display: block !important; }
    main { padding: 0 !important; box-shadow: none !important; }
    .rep-wrap { max-width: none; }
    .charts-row { display: flex; gap: 16px; }
    .chart-box { flex: 1 1 45%; }
    .kpi-grid { display: flex; flex-wrap: wrap; gap: 10px; }
    .kpi-card { flex: 1 1 140px; }
    .chart-box, .kpi-card, .table-wrap { break-inside: avoid; page-break-inside: avoid; }
    .print-copyright {
        display: block;
        margin-top: 1rem;
        color: #212529;
        text-align: center;
    }
}
</style>
</head>
<body class="bg-dark text-white">
<header>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom px-3">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?= $escapar($urlInicio) ?>">GPE</a>
            <div class="collapse navbar-collapse show" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="<?= $escapar($urlInicio) ?>">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="nosotroscuando.php">Quiénes somos</a></li>
                </ul>
                <a href="index.php" class="btn btn-orange btn-sm fw-bold text-red active action-btn action-btn--logout">Cerrar sesión</a>
            </div>
        </div>
    </nav>
</header>

<div class="d-flex dashboard-layout">
    <?php include __DIR__ . '/components/sidebar.php'; ?>

    <main class="flex-grow-1 p-4 bg-white text-dark rounded" id="containerpadre">
        <div class="rep-wrap">
        <?php if ($proyecto === null): ?>
            <!-- ===== SELECTOR DE PROYECTO ===== -->
            <div class="rep-head text-center mb-4">
                <p class="project-eyebrow">Reportes</p>
                <h1>Generar reporte</h1>
                <p class="text-muted mb-0">Elige un proyecto para ver y descargar su reporte en PDF.</p>
            </div>

            <?php if ($id !== ''): ?>
                <div class="alert alert-warning">El proyecto solicitado no existe o fue eliminado.</div>
            <?php endif; ?>

            <?php if ($proyectos === []): ?>
                <div class="alert alert-info">Todavía no hay proyectos registrados.</div>
            <?php else: ?>
                <form method="get" action="reportes.php" class="card p-4 shadow-sm">
                    <label for="id" class="form-label fw-bold">Proyecto</label>
                    <select name="id" id="id" class="form-select mb-3" required>
                        <option value="" disabled selected>-- Selecciona un proyecto --</option>
                        <?php foreach ($proyectos as $p): ?>
                            <?php if (!is_array($p)) continue; ?>
                            <option value="<?= $escapar($p['id'] ?? '') ?>"><?= $escapar($p['titulo'] ?? 'Sin título') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-orange fw-bold">Ver reporte</button>
                </form>

                <div class="list-group mt-4">
                    <?php foreach ($proyectos as $p): ?>
                        <?php if (!is_array($p)) continue; ?>
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                           href="reportes.php?id=<?= rawurlencode((string) ($p['id'] ?? '')) ?>">
                            <span><?= $escapar($p['titulo'] ?? 'Sin título') ?></span>
                            <span class="badge bg-warning text-dark">Ver reporte</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- ===== REPORTE ===== -->
            <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                <a href="reportes.php" class="btn btn-sm btn-outline-secondary">&larr; Elegir otro proyecto</a>
                <button type="button" class="btn btn-orange fw-bold" onclick="window.print()">🖨️ Guardar como PDF</button>
            </div>

            <div class="rep-head">
                <h1><?= $escapar($proyecto['titulo'] ?? 'Proyecto') ?></h1>
                <div class="meta">
                    <strong>Descripción:</strong> <?= $escapar($proyecto['descripcion'] ?? 'Sin descripción') ?><br>
                    <strong>Inicio:</strong> <?= $escapar($proyecto['fechai'] ?? '—') ?> &nbsp;|&nbsp;
                    <strong>Fecha límite:</strong> <?= $escapar($proyecto['fechat'] ?? '—') ?> &nbsp;|&nbsp;
                    <strong>Generado:</strong> <?= $escapar($hoy) ?>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="kpi-card"><strong><?= (int) $totalTareas ?></strong><span>Total tareas</span></div>
                <div class="kpi-card"><strong><?= (int) $completadas ?></strong><span>Completadas</span></div>
                <div class="kpi-card"><strong><?= (int) $pendientes ?></strong><span>Faltantes</span></div>
                <div class="kpi-card"><strong><?= number_format($horasTotal, 1) ?> h</strong><span>Horas totales</span></div>
                <div class="kpi-card"><strong><?= number_format($horasCumplidas, 1) ?> h</strong><span>Horas cumplidas</span></div>
                <div class="kpi-card"><strong><?= number_format($horasPendientes, 1) ?> h</strong><span>Horas faltantes</span></div>
                <div class="kpi-card"><strong><?= $avance ?>%</strong><span>Avance</span></div>
            </div>

            <div class="charts-row">
                <div class="chart-box">
                    <h5>Horas cumplidas vs. faltantes</h5>
                    <div class="canvas-holder"><canvas id="donutHoras"></canvas></div>
                </div>
                <div class="chart-box">
                    <h5>Tareas completadas vs. faltantes</h5>
                    <div class="canvas-holder"><canvas id="donutTareas"></canvas></div>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Tarea</th><th>Inicio</th><th>Fin</th><th>Peso</th><th>Horas</th><th>Estado</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tareas as $t): ?>
                            <?php if (!is_array($t)) continue; ?>
                            <?php $listo = filter_var($t['status'] ?? false, FILTER_VALIDATE_BOOLEAN); ?>
                            <tr>
                                <td><?= $escapar($t['nombre'] ?? '—') ?></td>
                                <td><?= $escapar($t['ifecha'] ?? '—') ?></td>
                                <td><?= $escapar($t['tfecha'] ?? '—') ?></td>
                                <td><?= $escapar($t['peso'] ?? '—') ?></td>
                                <td><?= $escapar(isset($t['timeslap']) ? (float) $t['timeslap'] : 0) ?> h</td>
                                <td class="<?= $listo ? 'badge-done' : 'badge-pend' ?>"><?= $listo ? '✅ Completada' : '⏳ Faltante' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($tareas === []): ?>
                            <tr><td colspan="6" class="text-center text-muted">Este proyecto no tiene tareas.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <p class="text-center text-muted mt-3 small">Reporte generado automáticamente por GPE — <?= $escapar($hoy) ?></p>
            <p class="print-copyright">© 2026 GPE. Todos los derechos reservados.</p>
        <?php endif; ?>
        </div>
    </main>
</div>

<?php if ($proyecto !== null): ?>
<script>
new Chart(document.getElementById('donutHoras'), {
    type: 'doughnut',
    data: {
        labels: ['Horas cumplidas', 'Horas faltantes'],
        datasets: [{
            data: [<?= (float) $horasCumplidas ?>, <?= (float) $horasPendientes ?>],
            backgroundColor: ['#36a269', '#ff6b00'],
            borderColor: '#ffffff',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '60%',
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } },
            tooltip: {
                callbacks: {
                    label: function (ctx) {
                        var total = ctx.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                        var pct = total > 0 ? (ctx.parsed / total * 100).toFixed(1) : '0.0';
                        return ' ' + ctx.parsed + ' h (' + pct + '%)';
                    }
                }
            }
        }
    }
});

new Chart(document.getElementById('donutTareas'), {
    type: 'doughnut',
    data: {
        labels: ['Completadas', 'Faltantes'],
        datasets: [{
            data: [<?= (int) $completadas ?>, <?= (int) $pendientes ?>],
            backgroundColor: ['#3478c5', '#e0a526'],
            borderColor: '#ffffff',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '60%',
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } }
        }
    }
});
</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>