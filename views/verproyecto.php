<?php
require_once __DIR__ . '/../controller/acceso_proyectos.php';

$rutaProyectos = __DIR__ . '/../data/proyectos.json';
$rutaTareas = __DIR__ . '/../data/tareas.json';
$proyectos = is_readable($rutaProyectos) ? json_decode(file_get_contents($rutaProyectos), true) : [];
$proyectos = is_array($proyectos) ? $proyectos : [];
$idProyecto = (string) ($_GET['id'] ?? $_POST['project_id'] ?? '');
$indiceProyecto = null;

foreach ($proyectos as $indice => $elemento) {
	if (is_array($elemento) && proyectoVisibleParaSesion($elemento) && (string) ($elemento['id'] ?? $indice) === $idProyecto) {
		$indiceProyecto = $indice;
		break;
	}
}

$calcularEstadoProyecto = static fn (array $tareas): bool => $tareas !== [] && count(array_filter(
	$tareas,
	static fn ($tarea) => filter_var($tarea['status'] ?? false, FILTER_VALIDATE_BOOLEAN)
)) === count($tareas);

$mensajeError = '';
$mensajeOk = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['accion'] ?? '') === 'alternar_estado' && $indiceProyecto !== null && proyectoEditableParaSesion($proyectos[$indiceProyecto])) {
	$proyecto = $proyectos[$indiceProyecto];
	$tareasProyecto = isset($proyecto['tareas']) && is_array($proyecto['tareas']) ? $proyecto['tareas'] : [];
	$idTarea = (string) ($_POST['task_id'] ?? '');
	$tareaActualizada = null;

	foreach ($tareasProyecto as &$tarea) {
		if ((string) ($tarea['id'] ?? '') === $idTarea) {
			$tarea['status'] = !filter_var($tarea['status'] ?? false, FILTER_VALIDATE_BOOLEAN);
			$tareaActualizada = $tarea;
			break;
		}
	}
	unset($tarea);

	if ($tareaActualizada === null) {
		$mensajeError = 'No se encontró la tarea seleccionada.';
	} else {
		$proyecto['tareas'] = $tareasProyecto;
		$proyecto['totalTareas'] = count($tareasProyecto);
		$proyecto['status'] = $calcularEstadoProyecto($tareasProyecto);
		$proyectos[$indiceProyecto] = $proyecto;

		$tareasGlobales = is_readable($rutaTareas) ? json_decode(file_get_contents($rutaTareas), true) : [];
		if (!is_array($tareasGlobales)) {
			$mensajeError = 'No fue posible leer el registro de tareas.';
		} else {
			$tareaEncontrada = false;
			foreach ($tareasGlobales as &$tareaGlobal) {
				if ((string) ($tareaGlobal['id'] ?? '') === $idTarea) {
					$tareaGlobal['status'] = $tareaActualizada['status'];
					$tareaEncontrada = true;
					break;
				}
			}
			unset($tareaGlobal);
			if (!$tareaEncontrada) {
				$tareasGlobales[] = $tareaActualizada;
			}

			$jsonProyectos = json_encode($proyectos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			$jsonTareas = json_encode($tareasGlobales, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			if ($jsonProyectos === false || $jsonTareas === false || file_put_contents($rutaProyectos, $jsonProyectos, LOCK_EX) === false || file_put_contents($rutaTareas, $jsonTareas, LOCK_EX) === false) {
				$mensajeError = 'No fue posible guardar el estado de la tarea.';
			} else {
				$mensajeOk = $tareaActualizada['status'] ? 'Tarea marcada como completada.' : 'Tarea reabierta.';
				header('Location: verproyecto.php?id=' . rawurlencode($idProyecto) . '&guardado=' . rawurlencode($mensajeOk));
				exit;
			}
		}
	}
}

if (isset($_GET['guardado'])) {
	$mensajeOk = (string) $_GET['guardado'];
}

$proyectoActual = $indiceProyecto !== null ? $proyectos[$indiceProyecto] : null;
$puedeEditarProyecto = $proyectoActual !== null && proyectoEditableParaSesion($proyectoActual);
$tareasProyecto = $proyectoActual && is_array($proyectoActual['tareas'] ?? null) ? $proyectoActual['tareas'] : [];
$completadas = count(array_filter($tareasProyecto, static fn ($tarea) => filter_var($tarea['status'] ?? false, FILTER_VALIDATE_BOOLEAN)));
$pendientes = count($tareasProyecto) - $completadas;
$proyectoCompleto = $calcularEstadoProyecto($tareasProyecto);
$escapar = static fn ($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $proyectoActual ? $escapar($proyectoActual['titulo'] ?? 'Proyecto') : 'Proyecto no encontrado' ?> - GPE</title>
	<link rel="stylesheet" href="../public/styles.css?v=202610051826">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-white">
	<header>
		<nav class="navbar navbar-expand-lg navbar-dark navbar-custom px-3">
			<div class="container-fluid">
				<a class="navbar-brand" href="liderindex.php">GPE</a>
				<div class="collapse navbar-collapse show" id="navbarNav">
					<ul class="navbar-nav me-auto mb-2 mb-lg-0">
						<li class="nav-item"><a class="nav-link" href="<?= isset($_SESSION['tipo']) && (string) $_SESSION['tipo'] === '0' ? 'liderindex.php' : 'seguidorindex.php' ?>">Inicio</a></li>
						<li class="nav-item"><a class="nav-link" href="nosotroscuando.php">Quiénes somos</a></li>
					</ul>
					<a href="index.php" class="btn btn-orange btn-sm fw-bold text-red active action-btn action-btn--logout">Cerrar sesión</a>
				</div>
			</div>
		</nav>
	</header>

	<div class="d-flex dashboard-layout">
		<?php
		$active = 'verproyecto';
		$projectId = $idProyecto;
		$extraLinks = [
			['href' => '#lista-tareas', 'label' => 'Tareas del proyecto'],
		];
		include __DIR__ . '/components/sidebar.php';
		?>

		<main class="flex-grow-1 p-4 bg-white text-dark rounded" id="containerpadre">
			<?php if ($proyectoActual === null): ?>
				<section class="project-detail-empty">
					<h1>Proyecto no encontrado</h1>
					<p>El proyecto solicitado no existe o ya no está disponible.</p>
					<a class="btn btn-orange" href="<?= isset($_SESSION['tipo']) && (string) $_SESSION['tipo'] === '0' ? 'liderindex.php' : 'seguidorindex.php' ?>">Volver a proyectos</a>
				</section>
			<?php else: ?>
				<div class="project-detail-wrap">
					<a class="project-back-link" href="<?= isset($_SESSION['tipo']) && (string) $_SESSION['tipo'] === '0' ? 'liderindex.php' : 'seguidorindex.php' ?>">&larr; Volver a proyectos</a>
					<section class="project-overview" aria-labelledby="project-title">
						<div class="project-overview-heading">
							<div>
								<p class="project-eyebrow">Detalle del proyecto</p>
								<h1 id="project-title"><?= $escapar($proyectoActual['titulo'] ?? 'Proyecto sin título') ?></h1>
							</div>
							<span class="badge-status <?= $proyectoCompleto ? 'status-completed' : 'status-in-progress' ?>">
								<?= $proyectoCompleto ? 'Completado' : 'En curso' ?>
							</span>
						</div>
						<p class="project-description"><?= nl2br($escapar($proyectoActual['descripcion'] ?? 'Sin descripción.')) ?></p>
						<div class="project-meta">
							<span><strong>Inicio:</strong> <?= $escapar($proyectoActual['fechai'] ?? 'Sin fecha') ?></span>
							<span><strong>Fecha límite:</strong> <?= $escapar($proyectoActual['fechat'] ?? 'Sin fecha') ?></span>
						</div>
						<div class="project-progress" aria-label="Resumen de tareas">
							<div><strong><?= count($tareasProyecto) ?></strong><span>Tareas totales</span></div>
							<div><strong><?= $completadas ?></strong><span>Tareas terminadas</span></div>
							<div><strong><?= $pendientes ?></strong><span>Tareas pendientes</span></div>
						</div>
					</section>
					<?php if ($mensajeError !== ''): ?><div class="alert alert-danger" role="alert"><?= $escapar($mensajeError) ?></div><?php endif; ?>
					<?php if ($mensajeOk !== ''): ?><div class="alert alert-success" role="status"><?= $escapar($mensajeOk) ?></div><?php endif; ?>

					<section class="task-list-section" id="lista-tareas" aria-labelledby="tasks-title">
						<div class="section-heading">
							<div><p class="project-eyebrow">Seguimiento</p><h2 id="tasks-title">Tareas</h2></div>
							<span class="text-secondary"><?= count($tareasProyecto) ?> en total</span>
						</div>
						<?php if ($tareasProyecto === []): ?>
							<p class="task-list-empty">Este proyecto todavía no tiene tareas.</p>
						<?php else: ?>
							<div class="project-task-list">
								<?php foreach ($tareasProyecto as $tarea): ?>
									<?php $terminada = filter_var($tarea['status'] ?? false, FILTER_VALIDATE_BOOLEAN); ?>
									<article class="project-task project-task-readonly <?= $terminada ? 'is-complete' : '' ?>">
										<div class="task-main">
											<span class="task-state-mark" aria-hidden="true"><?= $terminada ? '&#10003;' : '&#9675;' ?></span>
											<div class="task-content">
												<h3><?= $escapar($tarea['nombre'] ?? 'Tarea sin nombre') ?></h3>
												<p>Inicio: <?= $escapar($tarea['ifecha'] ?? 'Sin fecha') ?> <span aria-hidden="true">·</span> Límite: <?= $escapar($tarea['tfecha'] ?? 'Sin fecha') ?></p>
											</div>
										</div>
										<div class="project-task-meta-actions">
											<div class="task-details">
												<span><?= $escapar($tarea['timeslap'] ?? '0') ?> h</span>
												<span>Peso <?= $escapar($tarea['peso'] ?? '-') ?>/5</span>
											</div>
											<?php if ($puedeEditarProyecto): ?>
											<form method="post" action="verproyecto.php?id=<?= rawurlencode($idProyecto) ?>" class="task-status-form">
												<input type="hidden" name="project_id" value="<?= $escapar($idProyecto) ?>">
												<input type="hidden" name="task_id" value="<?= $escapar($tarea['id'] ?? '') ?>">
												<input type="hidden" name="accion" value="alternar_estado">
												<button class="btn btn-sm <?= $terminada ? 'btn-outline-success' : 'btn-success' ?>" type="submit"><?= $terminada ? 'Reabrir' : 'Marcar completada' ?></button>
											</form>
											<?php else: ?>
											<span class="text-secondary">Solo lectura</span>
											<?php endif; ?>
										</div>
									</article>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</section>
					<?php include __DIR__ . '/resumen_graficos.php'; ?>

				</div>
			<?php endif; ?>
		</main>
	</div>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
