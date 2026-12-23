<?php
require_once __DIR__ . '/../controller/acceso_proyectos.php';

$rutaProyectos = __DIR__ . '/../data/proyectos.json';
$contenido = is_readable($rutaProyectos) ? file_get_contents($rutaProyectos) : false;
$proyectos = $contenido !== false ? json_decode($contenido, true) : [];
$proyectos = is_array($proyectos) ? $proyectos : [];
$proyectos = filtrarProyectosVisibles($proyectos);
$datosGantt = [];
$zonaHoraria = new DateTimeZone('UTC');

// Paleta de colores para pintar cada proyecto de forma distinta.
$paleta = ['#ff6b00', '#3478c5', '#36a269', '#e0a526', '#9254a8', '#d94f70', '#32a6a6', '#8d6e63', '#5c6bc0', '#43a047'];

foreach ($proyectos as $proyecto) {
	if (!is_array($proyecto)) {
		continue;
	}

	$fechaInicio = $proyecto['fechai'] ?? '';
	$fechaFin = $proyecto['fechat'] ?? '';
	if (!is_string($fechaInicio) || !is_string($fechaFin)) {
		continue;
	}

	$inicio = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaInicio, $zonaHoraria);
	$fin = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaFin, $zonaHoraria);
	if (!$inicio || !$fin || $inicio->format('Y-m-d') !== $fechaInicio || $fin->format('Y-m-d') !== $fechaFin || $fin < $inicio) {
		continue;
	}

	$datosGantt[] = [
		'titulo' => (string) ($proyecto['titulo'] ?? 'Proyecto sin título'),
		'inicio' => $inicio->getTimestamp() * 1000,
		'fin' => $fin->getTimestamp() * 1000,
		'duracion' => $inicio->diff($fin)->days + 1,
		'color' => $paleta[count($datosGantt) % count($paleta)],
	];
}

$tipoLider = isset($_SESSION['tipo']) && (string) $_SESSION['tipo'] === '0';
$urlInicio = $tipoLider ? 'liderindex.php' : 'seguidorindex.php';
$escapar = static fn ($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$totalProyectos = count($datosGantt);
$duracionTotal = 0;
foreach ($datosGantt as $dato) {
	$duracionTotal += $dato['duracion'];
}
$duracionMedia = $totalProyectos > 0 ? (int) round($duracionTotal / $totalProyectos) : 0;

$datosJson = json_encode($datosGantt, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Diagrama de Gantt - GPE</title>
	<link rel="stylesheet" href="../public/styles.css?v=202610051826">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
	<style>
		.gantt-wrap {
			width: min(100%, 1100px);
			margin: 0 auto;
		}

		.gantt-head h1 {
			margin: 0;
			color: #212529;
			font-size: 1.7rem;
			font-weight: 700;
		}

		.gantt-subtitle {
			margin: 0.25rem 0 0;
			color: #6c757d;
		}

		.gantt-stats {
			display: flex;
			flex-wrap: wrap;
			gap: 0.75rem;
			margin: 1rem 0;
		}

		.gantt-stats > div {
			display: grid;
			min-width: 140px;
			gap: 0.1rem;
			padding: 0.6rem 0.9rem;
			border-radius: 10px;
			background: #212529;
			color: #e0e0e0;
		}

		.gantt-stats > div:nth-child(1) {
			border-left: 4px solid #ff6b00;
		}

		.gantt-stats > div:nth-child(2) {
			border-left: 4px solid #3478c5;
		}

		.gantt-stats strong {
			color: #fff;
			font-size: 1.3rem;
		}

		.gantt-stats span {
			color: #cbd5e1;
			font-size: 0.8rem;
		}

		.gantt-panel {
			padding: 1rem;
			border: 1px solid #e3e7ec;
			border-radius: 14px;
			background: linear-gradient(180deg, #ffffff 0%, #f8f9fb 100%);
			box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
		}

		.gantt-canvas {
			position: relative;
			height: 480px;
		}

		.gantt-legend {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
			gap: 0.5rem 1.25rem;
			list-style: none;
			padding: 0;
			margin: 1rem 0 0;
		}

		.gantt-legend li {
			display: flex;
			align-items: center;
			gap: 0.55rem;
			color: #212529;
			font-size: 0.9rem;
		}

		.gantt-legend .dot {
			width: 13px;
			height: 13px;
			border-radius: 4px;
			flex: none;
		}

		.gantt-legend .legend-name {
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
		}

		.gantt-legend small {
			margin-left: auto;
			color: #6c757d;
			white-space: nowrap;
		}

		.gantt-empty {
			padding: 2.5rem 1rem;
			border: 1px dashed #ced4da;
			border-radius: 12px;
			color: #495057;
			text-align: center;
		}

		@media (max-width: 768px) {
			.gantt-canvas { height: 380px; }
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
		$active = 'gantt';
		include __DIR__ . '/components/sidebar.php';
		?>

		<main class="flex-grow-1 p-4 bg-white text-dark rounded" id="containerpadre">
			<div class="gantt-wrap">
				<div class="gantt-head">
					<p class="project-eyebrow">Planificación</p>
					<h1>Diagrama de Gantt</h1>
					<p class="gantt-subtitle">Cada barra muestra el periodo planificado de un proyecto (fecha de inicio &rarr; fecha límite).</p>
				</div>
				<?php if ($datosGantt === []): ?>
					<div class="gantt-empty">
						<p class="mb-0">No hay proyectos con fechas válidas para mostrar.</p>
					</div>
				<?php else: ?>
					<div class="gantt-stats">
						<div><strong><?= (int) $totalProyectos ?></strong><span>Proyectos</span></div>
						<div><strong><?= (int) $duracionMedia ?></strong><span>Duración media (días)</span></div>
					</div>

					<div class="gantt-panel">
						<div class="gantt-canvas">
							<canvas id="gantt-chart" aria-label="Fechas de inicio y finalización de cada proyecto" role="img"></canvas>
						</div>
					</div>

					<ul class="gantt-legend" aria-label="Leyenda de proyectos">
						<?php foreach ($datosGantt as $dato): ?>
							<li>
								<span class="dot" style="background-color: <?= $escapar($dato['color']) ?>" aria-hidden="true"></span>
								<span class="legend-name" title="<?= $escapar($dato['titulo']) ?>"><?= $escapar($dato['titulo']) ?></span>
								<small><?= (int) $dato['duracion'] ?> días</small>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</main>
	</div>

	<?php if ($datosGantt !== []): ?>
		<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
		<script>
			const ganttProjects = <?= $datosJson ?: '[]' ?>;

			if (ganttProjects.length > 0) {
				const dayInMilliseconds = 24 * 60 * 60 * 1000;
				const earliestDate = Math.min(...ganttProjects.map((project) => project.inicio));
				const latestDate = Math.max(...ganttProjects.map((project) => project.fin));
				const formatDate = (timestamp) => new Date(timestamp).toLocaleDateString('es-ES', {
					timeZone: 'UTC', day: '2-digit', month: 'short', year: 'numeric'
				});

				new Chart(document.getElementById('gantt-chart'), {
					type: 'bar',
					data: {
						labels: ganttProjects.map((project) => project.titulo),
						datasets: [{
							label: 'Duración del proyecto',
							data: ganttProjects.map((project) => [project.inicio, project.fin]),
							backgroundColor: ganttProjects.map((project) => project.color + 'cc'),
							borderColor: ganttProjects.map((project) => project.color),
							borderWidth: 2,
							borderRadius: 8,
							borderSkipped: false,
							barPercentage: 0.72,
							categoryPercentage: 0.8
						}]
					},
					options: {
						indexAxis: 'y',
						responsive: true,
						maintainAspectRatio: false,
						animation: { duration: 900, easing: 'easeOutQuart' },
						plugins: {
							legend: { display: false },
							tooltip: {
								backgroundColor: '#212529',
								titleColor: '#ffffff',
								bodyColor: '#e0e0e0',
								padding: 12,
								cornerRadius: 8,
								callbacks: {
									title(items) { return ganttProjects[items[0].dataIndex].titulo; },
									label(context) {
										const project = ganttProjects[context.dataIndex];
										return ' ' + formatDate(project.inicio) + ' → ' + formatDate(project.fin) + ' (' + project.duracion + ' días)';
									}
								}
							}
						},
						scales: {
							x: {
								min: earliestDate - dayInMilliseconds,
								max: latestDate + dayInMilliseconds,
								grid: { color: 'rgba(0, 0, 0, 0.06)' },
								ticks: {
									color: '#495057',
									maxRotation: 0,
									autoSkip: true,
									font: { size: 10 },
									callback(value) { return formatDate(value); }
								},
								title: { display: true, text: 'Fechas', color: '#6c757d', font: { weight: 'bold' } }
							},
							y: {
								grid: { display: false },
								ticks: { color: '#212529', font: { size: 11, weight: '600' } },
								title: { display: true, text: 'Proyectos', color: '#6c757d', font: { weight: 'bold' } }
							}
						}
					}
				});
			}
		</script>
	<?php endif; ?>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
