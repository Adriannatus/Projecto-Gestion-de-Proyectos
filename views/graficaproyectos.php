<?php
require_once __DIR__ . '/../controller/acceso_proyectos.php';

$rutaProyectos = __DIR__ . '/../data/proyectos.json';
$contenido = is_readable($rutaProyectos) ? file_get_contents($rutaProyectos) : false;
$proyectos = $contenido !== false ? json_decode($contenido, true) : [];
$proyectos = is_array($proyectos) ? $proyectos : [];
$proyectos = filtrarProyectosVisibles($proyectos);

$zonaHoraria = new DateTimeZone('UTC');
$horasDeTarea = static fn ($tarea) => is_numeric($tarea['timeslap'] ?? null) ? (float) $tarea['timeslap'] : 0.0;

$labels = [];
$horasTotales = [];
$horasCumplidas = [];
$horasPendientes = [];
$tareasTotales = [];
$tareasCompletadas = [];
$tareasPendientes = [];
$avancePorProyecto = [];
$duracionPorProyecto = [];
$estadoProyectos = ['Finalizado' => 0, 'En curso' => 0, 'Sin tareas' => 0];
$totalesHoras = ['cumplidas' => 0.0, 'pendientes' => 0.0];

foreach ($proyectos as $proyecto) {
	if (!is_array($proyecto)) {
		continue;
	}

	$tareas = isset($proyecto['tareas']) && is_array($proyecto['tareas']) ? $proyecto['tareas'] : [];
	$sumaTotal = 0.0;
	$sumaCumplidas = 0.0;
	$totalTareas = 0;
	$completadas = 0;

	foreach ($tareas as $tarea) {
		if (!is_array($tarea)) {
			continue;
		}

		$horas = $horasDeTarea($tarea);
		$sumaTotal += $horas;
		$totalTareas++;

		if (filter_var($tarea['status'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
			$sumaCumplidas += $horas;
			$completadas++;
		}
	}

	$sumaPendientes = max(0.0, $sumaTotal - $sumaCumplidas);
	$tareasPendientesProyecto = $totalTareas - $completadas;

	// Avance por horas; si el proyecto no tiene horas, se calcula por tareas.
	if ($sumaTotal > 0) {
		$avance = ($sumaCumplidas / $sumaTotal) * 100;
	} elseif ($totalTareas > 0) {
		$avance = ($completadas / $totalTareas) * 100;
	} else {
		$avance = 0.0;
	}

	// Duración planificada (solo si las fechas son válidas).
	$duracion = 0;
	$fechaInicio = $proyecto['fechai'] ?? '';
	$fechaFin = $proyecto['fechat'] ?? '';
	if (is_string($fechaInicio) && is_string($fechaFin)) {
		$inicio = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaInicio, $zonaHoraria);
		$fin = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaFin, $zonaHoraria);
		if ($inicio && $fin && $inicio->format('Y-m-d') === $fechaInicio && $fin->format('Y-m-d') === $fechaFin && $fin >= $inicio) {
			$duracion = $inicio->diff($fin)->days + 1;
		}
	}

	// Estado del proyecto.
	if ($totalTareas === 0) {
		$estado = 'Sin tareas';
	} elseif ($completadas === $totalTareas) {
		$estado = 'Finalizado';
	} else {
		$estado = 'En curso';
	}
	$estadoProyectos[$estado]++;

	$labels[] = (string) ($proyecto['titulo'] ?? 'Proyecto sin título');
	$horasTotales[] = round($sumaTotal, 2);
	$horasCumplidas[] = round($sumaCumplidas, 2);
	$horasPendientes[] = round($sumaPendientes, 2);
	$tareasTotales[] = $totalTareas;
	$tareasCompletadas[] = $completadas;
	$tareasPendientes[] = $tareasPendientesProyecto;
	$avancePorProyecto[] = round($avance, 1);
	$duracionPorProyecto[] = $duracion;

	$totalesHoras['cumplidas'] += $sumaCumplidas;
	$totalesHoras['pendientes'] += $sumaPendientes;
}

$totalProyectos = count($labels);

$tipoLider = isset($_SESSION['tipo']) && (string) $_SESSION['tipo'] === '0';
$urlInicio = $tipoLider ? 'liderindex.php' : 'seguidorindex.php';
$escapar = static fn ($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$datosGraficas = json_encode([
	'labels' => $labels,
	'horasTotales' => $horasTotales,
	'horasCumplidas' => $horasCumplidas,
	'horasPendientes' => $horasPendientes,
	'tareasTotales' => $tareasTotales,
	'tareasCompletadas' => $tareasCompletadas,
	'tareasPendientes' => $tareasPendientes,
	'avance' => $avancePorProyecto,
	'duracion' => $duracionPorProyecto,
	'estado' => $estadoProyectos,
	'totalesHoras' => $totalesHoras,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Gráficas generales - GPE</title>
	<link rel="stylesheet" href="../public/styles.css?v=202610051826">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
	<style>
		.charts-wrap {
			width: min(100%, 1200px);
			margin: 0 auto;
		}

		.charts-head h1 {
			margin: 0;
			color: #212529;
			font-size: 1.7rem;
			font-weight: 700;
		}

		.charts-subtitle {
			margin: 0.25rem 0 0;
			color: #6c757d;
		}

		.charts-stats {
			display: flex;
			flex-wrap: wrap;
			gap: 0.75rem;
			margin: 1rem 0;
		}

		.stat-card {
			display: grid;
			min-width: 130px;
			gap: 0.1rem;
			padding: 0.6rem 0.9rem;
			border-radius: 10px;
			background: #212529;
			color: #e0e0e0;
			border-left: 4px solid #ff6b00;
		}

		.stat-card.is-green { border-left-color: #36a269; }
		.stat-card.is-blue { border-left-color: #3478c5; }
		.stat-card.is-purple { border-left-color: #9254a8; }
		.stat-card.is-gray { border-left-color: #adb5bd; }

		.stat-card strong {
			color: #fff;
			font-size: 1.3rem;
		}

		.stat-card span {
			color: #cbd5e1;
			font-size: 0.8rem;
		}

		.charts-grid {
			display: grid;
			grid-template-columns: repeat(2, minmax(0, 1fr));
			gap: 1rem;
		}

		.chart-panel {
			min-width: 0;
			padding: 1rem;
			border: 1px solid #e3e7ec;
			border-radius: 14px;
			background: linear-gradient(180deg, #ffffff 0%, #f8f9fb 100%);
			box-shadow: 0 10px 30px rgba(0, 0, 0, 0.07);
		}

		.chart-panel.span-2 {
			grid-column: 1 / -1;
		}

		.chart-panel h2 {
			margin: 0 0 0.6rem;
			color: #212529;
			font-size: 1rem;
			font-weight: 700;
		}

		.chart-canvas {
			position: relative;
			height: 300px;
		}

		.chart-panel.span-2 .chart-canvas {
			height: 340px;
		}

		.charts-empty {
			padding: 2.5rem 1rem;
			border: 1px dashed #ced4da;
			border-radius: 12px;
			color: #495057;
			text-align: center;
		}

		@media (max-width: 900px) {
			.charts-grid { grid-template-columns: 1fr; }
			.chart-canvas, .chart-panel.span-2 .chart-canvas { height: 280px; }
		}
	</style>
</head>
<body class="bg-dark text-white">
	<header>
		<nav class="navbar navbar-expand-lg navbar-dark navbar-custom px-3">
			<div class="container-fluid">
				<a class="navbar-brand" href="<?= $urlInicio ?>">GPE</a>
				<div class="collapse navbar-collapse show" id="navbarNav">
					<ul class="navbar-nav me-auto mb-2 mb-lg-0">
						<li class="nav-item"><a class="nav-link" href="<?= $urlInicio ?>">Inicio</a></li>
						<li class="nav-item"><a class="nav-link" href="nosotroscuando.php">Quiénes somos</a></li>
					</ul>
					<a href="index.php" class="btn btn-orange btn-sm fw-bold text-red active action-btn action-btn--logout">Cerrar sesión</a>
				</div>
			</div>
		</nav>
	</header>

	<div class="d-flex dashboard-layout">
		<?php
		$active = 'graficas';
		include __DIR__ . '/components/sidebar.php';
		?>

		<main class="flex-grow-1 p-4 bg-white text-dark rounded" id="containerpadre">
			<div class="charts-wrap">
				<div class="charts-head">
					<p class="project-eyebrow">Analítica</p>
					<h1>Gráficas generales</h1>
					<p class="charts-subtitle">Resumen visual del estado, las horas y el avance de todos los proyectos.</p>
				</div>

				<?php if ($labels === []): ?>
					<div class="charts-empty mt-3">
						<p class="mb-0">No hay proyectos guardados para mostrar.</p>
					</div>
				<?php else: ?>
					<div class="charts-stats">
						<div class="stat-card"><strong><?= (int) $totalProyectos ?></strong><span>Proyectos</span></div>
						<div class="stat-card is-green"><strong><?= (int) $estadoProyectos['Finalizado'] ?></strong><span>Finalizados</span></div>
						<div class="stat-card is-blue"><strong><?= (int) $estadoProyectos['En curso'] ?></strong><span>En curso</span></div>
						<div class="stat-card is-gray"><strong><?= (int) $estadoProyectos['Sin tareas'] ?></strong><span>Sin tareas</span></div>
						<div class="stat-card is-green"><strong><?= $escapar(number_format($totalesHoras['cumplidas'], 1)) ?> h</strong><span>Horas cumplidas</span></div>
						<div class="stat-card"><strong><?= $escapar(number_format($totalesHoras['pendientes'], 1)) ?> h</strong><span>Horas pendientes</span></div>
					</div>

					<div class="charts-grid">
						<article class="chart-panel">
							<h2>Estado de los proyectos</h2>
							<div class="chart-canvas">
								<canvas id="estadoChart" aria-label="Proyectos finalizados, en curso y sin tareas" role="img"></canvas>
							</div>
						</article>

						<article class="chart-panel">
							<h2>Distribución total de horas</h2>
							<div class="chart-canvas">
								<canvas id="horasDonut" aria-label="Horas cumplidas y pendientes en total" role="img"></canvas>
							</div>
						</article>

						<article class="chart-panel span-2">
							<h2>Horas por proyecto (cumplidas vs. pendientes)</h2>
							<div class="chart-canvas">
								<canvas id="horasChart" aria-label="Horas cumplidas y pendientes por proyecto" role="img"></canvas>
							</div>
						</article>

						<article class="chart-panel span-2">
							<h2>Tareas por proyecto (completadas vs. pendientes)</h2>
							<div class="chart-canvas">
								<canvas id="tareasChart" aria-label="Tareas completadas y pendientes por proyecto" role="img"></canvas>
							</div>
						</article>

						<article class="chart-panel">
							<h2>Avance por proyecto (%)</h2>
							<div class="chart-canvas">
								<canvas id="avanceChart" aria-label="Porcentaje de avance por proyecto" role="img"></canvas>
							</div>
						</article>

						<article class="chart-panel">
							<h2>Duración planificada por proyecto (días)</h2>
							<div class="chart-canvas">
								<canvas id="duracionChart" aria-label="Duración planificada en días por proyecto" role="img"></canvas>
							</div>
						</article>
					</div>
				<?php endif; ?>
			</div>
		</main>
	</div>

	<?php if ($labels !== []): ?>
		<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
		<script>
			const data = <?= $datosGraficas ?: '{}' ?>;
			const palette = ['#ff6b00', '#3478c5', '#36a269', '#e0a526', '#9254a8', '#d94f70', '#32a6a6', '#8d6e63', '#5c6bc0', '#43a047'];
			const axisColor = '#6c757d';
			const gridColor = 'rgba(0, 0, 0, 0.06)';
			const byIndex = (index) => palette[index % palette.length];

			const baseTooltip = {
				backgroundColor: '#212529',
				titleColor: '#ffffff',
				bodyColor: '#e0e0e0',
				padding: 10,
				cornerRadius: 8
			};

			// 1. Estado de los proyectos (dona).
			new Chart(document.getElementById('estadoChart'), {
				type: 'doughnut',
				data: {
					labels: Object.keys(data.estado),
					datasets: [{
						data: Object.values(data.estado),
						backgroundColor: ['#36a269', '#ff6b00', '#adb5bd'],
						borderColor: '#ffffff',
						borderWidth: 2
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					cutout: '58%',
					plugins: {
						legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } },
						tooltip: Object.assign({}, baseTooltip, {
							callbacks: {
								label(context) {
									const total = context.dataset.data.reduce((a, b) => a + b, 0);
									const pct = total > 0 ? (context.parsed / total * 100).toFixed(1) : '0.0';
									return ' ' + context.label + ': ' + context.parsed + ' (' + pct + '%)';
								}
							}
						})
					}
				}
			});

			// 2. Distribución total de horas (dona).
			new Chart(document.getElementById('horasDonut'), {
				type: 'doughnut',
				data: {
					labels: ['Horas cumplidas', 'Horas pendientes'],
					datasets: [{
						data: [data.totalesHoras.cumplidas, data.totalesHoras.pendientes],
						backgroundColor: ['#36a269', '#ff6b00'],
						borderColor: '#ffffff',
						borderWidth: 2
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					cutout: '58%',
					plugins: {
						legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } },
						tooltip: Object.assign({}, baseTooltip, {
							callbacks: {
								label(context) {
									const total = context.dataset.data.reduce((a, b) => a + b, 0);
									const pct = total > 0 ? (context.parsed / total * 100).toFixed(1) : '0.0';
									return ' ' + context.parsed + ' h (' + pct + '%)';
								}
							}
						})
					}
				}
			});

			// 3. Horas por proyecto: cumplidas vs pendientes (barras horizontales apiladas).
			new Chart(document.getElementById('horasChart'), {
				type: 'bar',
				data: {
					labels: data.labels,
					datasets: [
						{ label: 'Cumplidas', data: data.horasCumplidas, backgroundColor: '#36a269', borderRadius: 4, stack: 'horas' },
						{ label: 'Pendientes', data: data.horasPendientes, backgroundColor: '#ff6b00', borderRadius: 4, stack: 'horas' }
					]
				},
				options: {
					indexAxis: 'y',
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } },
						tooltip: Object.assign({}, baseTooltip)
					},
					scales: {
						x: { stacked: true, beginAtZero: true, grid: { color: gridColor }, ticks: { color: axisColor }, title: { display: true, text: 'Horas', color: axisColor } },
						y: { stacked: true, grid: { display: false }, ticks: { color: '#212529', font: { size: 10 } } }
					}
				}
			});

			// 4. Tareas por proyecto: completadas vs pendientes (barras apiladas).
			new Chart(document.getElementById('tareasChart'), {
				type: 'bar',
				data: {
					labels: data.labels,
					datasets: [
						{ label: 'Completadas', data: data.tareasCompletadas, backgroundColor: '#3478c5', borderRadius: 4, stack: 'tareas' },
						{ label: 'Pendientes', data: data.tareasPendientes, backgroundColor: '#e0a526', borderRadius: 4, stack: 'tareas' }
					]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } },
						tooltip: Object.assign({}, baseTooltip)
					},
					scales: {
						x: { stacked: true, grid: { display: false }, ticks: { color: '#212529', font: { size: 10 }, maxRotation: 45, minRotation: 0 } },
						y: { stacked: true, beginAtZero: true, grid: { color: gridColor }, ticks: { color: axisColor, precision: 0 }, title: { display: true, text: 'Tareas', color: axisColor } }
					}
				}
			});

			// 5. Avance por proyecto (%).
			new Chart(document.getElementById('avanceChart'), {
				type: 'bar',
				data: {
					labels: data.labels,
					datasets: [{
						label: 'Avance',
						data: data.avance,
						backgroundColor: data.avance.map((v) => (v >= 100 ? '#36a269' : v >= 50 ? '#e0a526' : '#ff6b00')),
						borderRadius: 5,
						barPercentage: 0.7
					}]
				},
				options: {
					indexAxis: 'y',
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						legend: { display: false },
						tooltip: Object.assign({}, baseTooltip, {
							callbacks: { label(context) { return ' ' + context.parsed.x + '%'; } }
						})
					},
					scales: {
						x: { beginAtZero: true, max: 100, grid: { color: gridColor }, ticks: { color: axisColor, callback: (value) => value + '%' } },
						y: { grid: { display: false }, ticks: { color: '#212529', font: { size: 10 } } }
					}
				}
			});

			// 6. Duración planificada por proyecto (días).
			new Chart(document.getElementById('duracionChart'), {
				type: 'bar',
				data: {
					labels: data.labels,
					datasets: [{
						label: 'Días',
						data: data.duracion,
						backgroundColor: data.labels.map((_, index) => byIndex(index) + 'cc'),
						borderColor: data.labels.map((_, index) => byIndex(index)),
						borderWidth: 2,
						borderRadius: 5,
						barPercentage: 0.7
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						legend: { display: false },
						tooltip: Object.assign({}, baseTooltip, {
							callbacks: { label(context) { return ' ' + context.parsed.y + ' días'; } }
						})
					},
					scales: {
						x: { grid: { display: false }, ticks: { color: '#212529', font: { size: 10 }, maxRotation: 45, minRotation: 0 } },
						y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: axisColor, precision: 0 }, title: { display: true, text: 'Días', color: axisColor } }
					}
				}
			});
		</script>
	<?php endif; ?>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
