<?php
require_once __DIR__ . '/../controller/acceso_proyectos.php';

$rutaProyectos = __DIR__ . '/../data/proyectos.json';
$proyectos = is_readable($rutaProyectos) ? json_decode(file_get_contents($rutaProyectos), true) : [];
$proyectos = is_array($proyectos) ? $proyectos : [];
$proyectos = filtrarProyectosVisibles($proyectos);
$idProyecto = (string) ($_GET['id'] ?? '');
$indiceProyecto = null;

foreach ($proyectos as $indice => $elemento) {
	if (is_array($elemento) && (string) ($elemento['id'] ?? $indice) === $idProyecto) {
		$indiceProyecto = $indice;
		break;
	}
}

// Convierte las horas estimadas de una tarea a número.
$horasDeTarea = static fn ($tarea) => is_numeric($tarea['timeslap'] ?? null) ? (float) $tarea['timeslap'] : 0.0;

// Suma las horas totales, cumplidas y faltantes de un conjunto de tareas.
$resumenHoras = static function (array $tareas) use ($horasDeTarea): array {
	$total = 0.0;
	$cumplidas = 0.0;
	$tareasTotales = 0;
	$tareasCumplidas = 0;

	foreach ($tareas as $tarea) {
		if (!is_array($tarea)) {
			continue;
		}

		$horas = $horasDeTarea($tarea);
		$total += $horas;
		$tareasTotales++;

		if (filter_var($tarea['status'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
			$cumplidas += $horas;
			$tareasCumplidas++;
		}
	}

	return [
		'total' => $total,
		'cumplidas' => $cumplidas,
		'faltantes' => max(0.0, $total - $cumplidas),
		'tareasTotales' => $tareasTotales,
		'tareasCumplidas' => $tareasCumplidas,
		'porcentaje' => $total > 0 ? ($cumplidas / $total) * 100 : 0.0,
	];
};

$formatearHoras = static function (float $horas): string {
	return floor($horas) === $horas ? (string) (int) $horas : number_format($horas, 2, '.', '');
};

$escapar = static fn ($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
$tipoLider = isset($_SESSION['tipo']) && (string) $_SESSION['tipo'] === '0';
$urlInicio = $tipoLider ? 'liderindex.php' : 'seguidorindex.php';

$proyectoActual = $indiceProyecto !== null ? $proyectos[$indiceProyecto] : null;
$proyectoInvalido = $idProyecto !== '' && $proyectoActual === null;
$resumenActual = null;
$filasTareas = [];

if ($proyectoActual !== null) {
	$tareasProyecto = isset($proyectoActual['tareas']) && is_array($proyectoActual['tareas']) ? $proyectoActual['tareas'] : [];
	$resumenActual = $resumenHoras($tareasProyecto);

	foreach ($tareasProyecto as $numero => $tarea) {
		if (!is_array($tarea)) {
			continue;
		}

		$filasTareas[] = [
			'nombre' => (string) ($tarea['nombre'] ?? 'Tarea ' . ($numero + 1)),
			'terminada' => filter_var($tarea['status'] ?? false, FILTER_VALIDATE_BOOLEAN),
			'horas' => $horasDeTarea($tarea),
		];
	}
}

// Resumen de horas de todos los proyectos, usado cuando no se elige uno en concreto.
$resumenesProyectos = [];
foreach ($proyectos as $indice => $proyecto) {
	if (!is_array($proyecto)) {
		continue;
	}

	$tareas = isset($proyecto['tareas']) && is_array($proyecto['tareas']) ? $proyecto['tareas'] : [];
	$resumenesProyectos[] = [
		'id' => (string) ($proyecto['id'] ?? $indice),
		'titulo' => (string) ($proyecto['titulo'] ?? 'Proyecto sin título'),
		'resumen' => $resumenHoras($tareas),
	];
}

$datosGrafico = json_encode([
	'cumplidas' => $resumenActual['cumplidas'] ?? 0,
	'faltantes' => $resumenActual['faltantes'] ?? 0,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $proyectoActual ? $escapar(($proyectoActual['titulo'] ?? 'Proyecto') . ' - Horas') : 'Horas por proyecto' ?> - GPE</title>
	<link rel="stylesheet" href="../public/styles.css?v=202610051826">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
	<style>
		.hours-split {
			display: grid;
			grid-template-columns: minmax(0, 320px) minmax(0, 1fr);
			gap: 1rem;
			align-items: start;
			margin-bottom: 1.5rem;
		}

		.hours-panel {
			min-width: 0;
			padding: 0.85rem;
			border: 1px solid #dee2e6;
			border-radius: 8px;
			background-color: #f8f9fa;
		}

		.hours-panel h2 {
			margin: 0 0 0.5rem;
			color: #212529;
			font-size: 1rem;
			font-weight: 700;
		}

		.hours-chart-canvas {
			position: relative;
			height: 260px;
		}

		.hours-table {
			width: 100%;
			margin: 0;
			border-collapse: collapse;
		}

		.hours-table th,
		.hours-table td {
			padding: 0.55rem 0.6rem;
			border-bottom: 1px solid #dee2e6;
			color: #212529;
			font-size: 0.9rem;
			text-align: left;
			vertical-align: middle;
		}

		.hours-table th {
			color: #b94d00;
			font-size: 0.78rem;
			font-weight: 700;
			letter-spacing: 0.04em;
			text-transform: uppercase;
		}

		.hours-table .numeric {
			text-align: right;
			white-space: nowrap;
		}

		.hours-table .status-done {
			color: #198754;
			font-weight: 600;
		}

		.hours-table .status-pending {
			color: #c65300;
			font-weight: 600;
		}

		.hours-progress-text {
			margin: 1rem 0 0;
			color: #cbd5e1;
		}

		.hours-progress-text strong {
			color: #fff;
		}

		@media (max-width: 768px) {
			.hours-split { grid-template-columns: 1fr; }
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
		$active = 'horas';
		$projectId = $idProyecto;
		include __DIR__ . '/components/sidebar.php';
		?>

		<main class="flex-grow-1 p-4 bg-white text-dark rounded" id="containerpadre">
			<?php if ($proyectoActual === null): ?>
				<section class="project-detail-empty">
					<h1>Horas cumplidas por proyecto</h1>
					<p>Selecciona un proyecto para ver las horas cumplidas y las que faltan.</p>
					<?php if ($proyectoInvalido): ?>
						<div class="alert alert-warning" role="alert">El proyecto solicitado no existe o ya no está disponible.</div>
					<?php endif; ?>
					<?php if ($resumenesProyectos === []): ?>
						<p>No hay proyectos guardados.</p>
					<?php else: ?>
						<div class="hours-panel mt-3">
							<table class="hours-table">
								<thead>
									<tr>
										<th>Proyecto</th>
										<th class="numeric">Total</th>
										<th class="numeric">Cumplidas</th>
										<th class="numeric">Faltantes</th>
										<th class="numeric">Avance</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($resumenesProyectos as $item): ?>
										<?php $resumenItem = $item['resumen']; ?>
										<tr>
											<td><?= $escapar($item['titulo']) ?></td>
											<td class="numeric"><?= $escapar($formatearHoras($resumenItem['total'])) ?> h</td>
											<td class="numeric status-done"><?= $escapar($formatearHoras($resumenItem['cumplidas'])) ?> h</td>
											<td class="numeric status-pending"><?= $escapar($formatearHoras($resumenItem['faltantes'])) ?> h</td>
											<td class="numeric"><?= $escapar(number_format($resumenItem['porcentaje'], 1)) ?>%</td>
											<td class="numeric">
												<a class="btn btn-sm btn-orange text-white" href="horasproyecto.php?id=<?= rawurlencode($item['id']) ?>">Ver</a>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</section>
			<?php else: ?>
				<div class="project-detail-wrap">
					<a class="project-back-link" href="<?= $urlInicio ?>">&larr; Volver a proyectos</a>
					<section class="project-overview" aria-labelledby="project-title">
						<div class="project-overview-heading">
							<div>
								<p class="project-eyebrow">Horas del proyecto</p>
								<h1 id="project-title"><?= $escapar($proyectoActual['titulo'] ?? 'Proyecto sin título') ?></h1>
							</div>
							<span class="badge-status <?= $resumenActual['faltantes'] <= 0 && $resumenActual['tareasTotales'] > 0 ? 'status-completed' : 'status-in-progress' ?>">
								<?= $resumenActual['faltantes'] <= 0 && $resumenActual['tareasTotales'] > 0 ? 'Completado' : 'En curso' ?>
							</span>
						</div>
						<p class="project-description"><?= nl2br($escapar($proyectoActual['descripcion'] ?? 'Sin descripción.')) ?></p>
						<div class="project-meta">
							<span><strong>Inicio:</strong> <?= $escapar($proyectoActual['fechai'] ?? 'Sin fecha') ?></span>
							<span><strong>Fecha límite:</strong> <?= $escapar($proyectoActual['fechat'] ?? 'Sin fecha') ?></span>
						</div>
						<div class="project-progress" aria-label="Resumen de horas">
							<div><strong><?= $escapar($formatearHoras($resumenActual['total'])) ?> h</strong><span>Horas totales</span></div>
							<div><strong><?= $escapar($formatearHoras($resumenActual['cumplidas'])) ?> h</strong><span>Horas cumplidas</span></div>
							<div><strong><?= $escapar($formatearHoras($resumenActual['faltantes'])) ?> h</strong><span>Horas faltantes</span></div>
						</div>
						<p class="hours-progress-text">
							Avance: <strong><?= $escapar(number_format($resumenActual['porcentaje'], 1)) ?>%</strong>
							(<?= (int) $resumenActual['tareasCumplidas'] ?> de <?= (int) $resumenActual['tareasTotales'] ?> tareas completadas)
						</p>
					</section>

					<div class="hours-split">
						<article class="hours-panel">
							<h2>Horas cumplidas vs. faltantes</h2>
							<div class="hours-chart-canvas">
								<canvas id="hours-chart" aria-label="Horas cumplidas y faltantes del proyecto" role="img"></canvas>
							</div>
							<p class="project-chart-empty" id="hours-chart-empty" hidden>Este proyecto todavía no tiene horas registradas.</p>
						</article>

						<article class="hours-panel">
							<h2>Detalle por tarea</h2>
							<table class="hours-table">
								<thead>
									<tr>
										<th>Tarea</th>
										<th>Estado</th>
										<th class="numeric">Horas</th>
									</tr>
								</thead>
								<tbody>
									<?php if ($filasTareas === []): ?>
										<tr><td colspan="3">Este proyecto todavía no tiene tareas.</td></tr>
									<?php else: ?>
										<?php foreach ($filasTareas as $fila): ?>
											<tr>
												<td><?= $escapar($fila['nombre']) ?></td>
												<td class="<?= $fila['terminada'] ? 'status-done' : 'status-pending' ?>"><?= $fila['terminada'] ? 'Cumplida' : 'Faltante' ?></td>
												<td class="numeric"><?= $escapar($formatearHoras($fila['horas'])) ?> h</td>
											</tr>
										<?php endforeach; ?>
									<?php endif; ?>
								</tbody>
							</table>
						</article>
					</div>
				</div>
			<?php endif; ?>
		</main>
	</div>

	<?php if ($proyectoActual !== null): ?>
		<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
		<script>
			const hoursData = <?= $datosGrafico ?: '{"cumplidas":0,"faltantes":0}' ?>;

			if (hoursData.cumplidas <= 0 && hoursData.faltantes <= 0) {
				document.getElementById('hours-chart').hidden = true;
				document.getElementById('hours-chart-empty').hidden = false;
			} else {
				new Chart(document.getElementById('hours-chart'), {
					type: 'doughnut',
					data: {
						labels: ['Horas cumplidas', 'Horas faltantes'],
						datasets: [{
							data: [hoursData.cumplidas, hoursData.faltantes],
							backgroundColor: ['#22c55e', '#ff6b00'],
							borderColor: '#ffffff',
							borderWidth: 2
						}]
					},
					options: {
						responsive: true,
						maintainAspectRatio: false,
						plugins: {
							legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } },
							tooltip: {
								callbacks: {
									label(context) {
										const total = hoursData.cumplidas + hoursData.faltantes;
										const value = context.parsed;
										const percentage = total > 0 ? (value / total * 100).toFixed(1) : '0.0';
										return `${context.label}: ${value} h (${percentage}%)`;
									}
								}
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
