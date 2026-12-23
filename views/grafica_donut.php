<?php
require_once __DIR__ . '/../controller/acceso_proyectos.php';

$rutaProyectos = __DIR__ . '/../data/proyectos.json';
$contenido = is_readable($rutaProyectos) ? file_get_contents($rutaProyectos) : false;
$proyectos = $contenido !== false ? json_decode($contenido, true) : [];
$proyectos = is_array($proyectos) ? $proyectos : [];
$proyectos = filtrarProyectosVisibles($proyectos);
$datosProyectos = [];
$zonaHoraria = new DateTimeZone('UTC');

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

	$datosProyectos[] = [
		'titulo' => (string) ($proyecto['titulo'] ?? 'Proyecto sin título'),
		'inicio' => $fechaInicio,
		'fin' => $fechaFin,
		'duracion' => $inicio->diff($fin)->days + 1,
	];
}

$datosJson = json_encode($datosProyectos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Duración de proyectos - GPE</title>
	<style>
		body {
			margin: 0;
			padding: 2rem;
			background: #f3f4f6;
			color: #212529;
			font-family: Arial, sans-serif;
		}

		main {
			max-width: 1100px;
			margin: 0 auto;
		}

		.chart-container {
			position: relative;
			height: 420px;
			padding: 1rem;
			background: #fff;
			border: 1px solid #d9dee3;
			border-radius: 8px;
		}

		.back-link {
			display: inline-block;
			margin-top: 2rem;
			color: #c65300;
		}

		body.donut-page > footer {
			margin-top: 2rem !important;
		}



		@media (max-width: 600px) {
			body { padding: 1rem; }
			.chart-container { height: 380px; padding: 0.5rem; }
		}
	</style>
</head>
<body class="donut-page">
	<main>
		<h1>Duración de proyectos</h1>
		<p id="chart-message" role="status"></p>
		<div class="chart-container" id="chart-container" hidden>
			<canvas id="project-duration-chart" aria-label="Duración planificada de cada proyecto en días" role="img"></canvas>
		</div>
		<a class="back-link" href="liderindex.php">Volver a proyectos</a>
	</main>

	<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
	<script>
		const projects = <?= $datosJson ?: '[]' ?>;
		const message = document.getElementById('chart-message');
		const container = document.getElementById('chart-container');

		if (projects.length === 0) {
			message.textContent = 'No hay proyectos con fechas válidas para mostrar.';
		} else {
			message.textContent = 'Cada porción representa la duración planificada de un proyecto.';
			container.hidden = false;

			const colors = ['#ff6b00', '#3478c5', '#36a269', '#e0a526', '#9254a8', '#d94f70', '#32a6a6'];
			new Chart(document.getElementById('project-duration-chart'), {
				type: 'pie',
				data: {
					labels: projects.map((project) => project.titulo),
					datasets: [{
						label: 'Duración planificada',
						data: projects.map((project) => project.duracion),
						backgroundColor: projects.map((project, index) => colors[index % colors.length]),
						borderColor: '#ffffff',
						borderWidth: 1,
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						legend: { position: 'bottom' },
						tooltip: {
							callbacks: {
								label(context) {
									const project = projects[context.dataIndex];
									const totalDays = projects.reduce((total, item) => total + item.duracion, 0);
									const percentage = (project.duracion / totalDays * 100).toFixed(1);
									return `${project.titulo}: ${project.duracion} días (${percentage}%) · ${project.inicio} - ${project.fin}`;
								}
							}
						}
					}
				}
			});
		}
	</script>
	<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
