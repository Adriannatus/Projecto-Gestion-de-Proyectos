<?php
session_start();

$rutaProyectos = __DIR__ . '/../data/proyectos.json';
$contenido = is_readable($rutaProyectos) ? file_get_contents($rutaProyectos) : false;
$proyectos = $contenido !== false ? json_decode($contenido, true) : [];
$proyectos = is_array($proyectos) ? $proyectos : [];

// Primero calculamos los datos del Gantt (sin pintar) para usarlos en las tarjetas de resumen.
$ganttProyectosCrudos = $proyectos;
$ganttRenderizar = false;
include __DIR__ . '/components/gantttareas.php';

$tipoLider = isset($_SESSION['tipo']) && (string) $_SESSION['tipo'] === '0';
$urlInicio = $tipoLider ? 'liderindex.php' : 'seguidorindex.php';
$escapar = static fn ($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$totalProyectos = count($datosGanttProyectos);
$totalTareasGantt = $contadorTareasGantt;
$duracionTotalTareas = 0;
foreach ($datosGanttProyectos as $datoProyectoGantt) {
	foreach ($datoProyectoGantt['tareas'] as $datoTareaGantt) {
		$duracionTotalTareas += $datoTareaGantt['duracion'];
	}
}
$duracionMediaTareas = $totalTareasGantt > 0 ? (int) round($duracionTotalTareas / $totalTareasGantt) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Diagrama de Gantt - GPE</title>
	<link rel="stylesheet" href="../public/styles.css">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
	<style>
		.gantt-wrap {
			width: min(100%, 1500px);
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
			min-width: 150px;
			gap: 0.15rem;
			padding: 0.75rem 1rem;
			border: 1px solid #e3e7ec;
			border-radius: 10px;
			background: #f8f9fa;
		}

		.gantt-stats > div:nth-child(1) {
			border-left: 4px solid #ff6b00;
		}

		.gantt-stats > div:nth-child(2) {
			border-left: 4px solid #3478c5;
		}

		.gantt-stats > div:nth-child(3) {
			border-left: 4px solid #36a269;
		}

		.gantt-stats strong {
			color: #212529;
			font-size: 1.4rem;
			line-height: 1.1;
		}

		.gantt-stats span {
			color: #6c757d;
			font-size: 0.72rem;
			font-weight: 600;
			letter-spacing: 0.04em;
			text-transform: uppercase;
		}

		.gantt-empty {
			padding: 2.5rem 1rem;
			border: 1px dashed #ced4da;
			border-radius: 12px;
			color: #495057;
			text-align: center;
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
					<a href="index.php" class="btn btn-orange btn-sm fw-bold text-red active">Cerrar sesión</a>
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
					<p class="gantt-subtitle">Un panel por proyecto con el Gantt de sus tareas: cada barra va desde la fecha de inicio hasta la fecha límite de la tarea.</p>
				</div>

				<?php if ($totalProyectos === 0): ?>
					<div class="gantt-empty">
						<p class="mb-0">No hay proyectos para mostrar.</p>
					</div>
				<?php else: ?>
					<div class="gantt-stats">
						<div><strong><?= (int) $totalProyectos ?></strong><span>Proyectos</span></div>
						<div><strong><?= (int) $totalTareasGantt ?></strong><span>Tareas planificadas</span></div>
						<div><strong><?= (int) $duracionMediaTareas ?></strong><span>Duración media (días)</span></div>
					</div>

					<?php
					$ganttProyectosCrudos = $proyectos;
					$ganttRenderizar = true;
					include __DIR__ . '/components/gantttareas.php';
					?>
				<?php endif; ?>
			</div>
		</main>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>

