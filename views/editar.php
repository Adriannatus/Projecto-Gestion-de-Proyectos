<?php
session_start();

$rutaProyectos = __DIR__ . '/../data/proyectos.json';
$rutaTareas = __DIR__ . '/../data/tareas.json';
$proyectos = is_readable($rutaProyectos) ? json_decode(file_get_contents($rutaProyectos), true) : [];
$proyectos = is_array($proyectos) ? $proyectos : [];
$idProyecto = (string) ($_GET['id'] ?? $_POST['project_id'] ?? '');
$indiceProyecto = null;

foreach ($proyectos as $indice => $elemento) {
	if ((string) ($elemento['id'] ?? $indice) === $idProyecto) {
		$indiceProyecto = $indice;
		break;
	}
}

$mensajeError = '';
$mensajeOk = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $indiceProyecto !== null) {
	$proyecto = $proyectos[$indiceProyecto];
	$tareasProyecto = isset($proyecto['tareas']) && is_array($proyecto['tareas']) ? $proyecto['tareas'] : [];
	$accion = (string) ($_POST['accion'] ?? '');
	$tareaActualizada = null;
		$eliminarTarea = false;
	$editarProyecto = false;
	$idsTareasProyecto = [];

	if ($accion === 'editar_proyecto') {
		$titulo = trim((string) ($_POST['titulo'] ?? ''));
		$descripcion = trim((string) ($_POST['descripcion'] ?? ''));
		$fechaInicio = (string) ($_POST['fechai'] ?? '');
		$fechaFin = (string) ($_POST['fechat'] ?? '');

		if ($titulo === '' || $descripcion === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)) {
			$mensajeError = 'Completa el título, la descripción y las fechas del proyecto.';
		} elseif ($fechaFin < $fechaInicio) {
			$mensajeError = 'La fecha límite no puede ser anterior a la fecha de inicio del proyecto.';
		} else {
			$idsTareasProyecto = [];
			foreach ($tareasProyecto as &$tareaProyecto) {
				$idsTareasProyecto[] = (string) ($tareaProyecto['id'] ?? '');
				$tareaProyecto['nombrep'] = $titulo;
			}
			unset($tareaProyecto);

			$proyecto['titulo'] = $titulo;
			$proyecto['descripcion'] = $descripcion;
			$proyecto['fechai'] = $fechaInicio;
			$proyecto['fechat'] = $fechaFin;
			$proyecto['tareas'] = $tareasProyecto;
			$editarProyecto = true;
			$mensajeOk = 'Proyecto actualizado.';
		}
	} elseif ($accion === 'agregar' || $accion === 'editar') {
		$nombre = trim((string) ($_POST['nombre'] ?? ''));
		$fechaInicio = (string) ($_POST['ifecha'] ?? '');
		$fechaFin = (string) ($_POST['tfecha'] ?? '');
		$peso = (string) ($_POST['peso'] ?? '');
		$horas = (string) ($_POST['timeslap'] ?? '');

		if ($nombre === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin) || !is_numeric($peso) || $peso < 1 || $peso > 5 || !is_numeric($horas) || $horas < 1 || $horas > 120) {
			$mensajeError = 'Revisa los datos: completa el nombre, las fechas, el peso (1-5) y las horas (1-120).';
		} elseif ($fechaFin < $fechaInicio) {
			$mensajeError = 'La fecha límite de la tarea no puede ser anterior a su fecha de inicio.';
		} elseif ($accion === 'agregar') {
			$idsExistentes = array_map(static fn ($tarea) => (string) ($tarea['id'] ?? ''), $tareasProyecto);
			do {
				$idTarea = (string) round(microtime(true) * 1000);
			} while (in_array($idTarea, $idsExistentes, true));

			$tareaActualizada = [
				'id' => (int) $idTarea,
				'nombre' => $nombre,
				'nombrep' => (string) ($proyecto['titulo'] ?? ''),
				'ifecha' => $fechaInicio,
				'tfecha' => $fechaFin,
				'peso' => $peso,
				'timeslap' => $horas,
				'status' => false,
			];
			$tareasProyecto[] = $tareaActualizada;
			$mensajeOk = 'Tarea agregada.';
		} else {
			$idTarea = (string) ($_POST['task_id'] ?? '');
			foreach ($tareasProyecto as &$tarea) {
				if ((string) ($tarea['id'] ?? '') === $idTarea) {
					$tarea['nombre'] = $nombre;
					$tarea['ifecha'] = $fechaInicio;
					$tarea['tfecha'] = $fechaFin;
					$tarea['peso'] = $peso;
					$tarea['timeslap'] = $horas;
					$tareaActualizada = $tarea;
					break;
				}
			}
			unset($tarea);

			if ($tareaActualizada === null) {
				$mensajeError = 'No se encontró la tarea que intentas editar.';
			} else {
				$mensajeOk = 'Tarea actualizada.';
			}
		}
	} elseif ($accion === 'eliminar') {
		$idTarea = (string) ($_POST['task_id'] ?? '');
		foreach ($tareasProyecto as $indiceTarea => $tarea) {
			if ((string) ($tarea['id'] ?? '') === $idTarea) {
				$tareaActualizada = $tarea;
				unset($tareasProyecto[$indiceTarea]);
				break;
			}
		}
		$tareasProyecto = array_values($tareasProyecto);

		if ($tareaActualizada === null) {
			$mensajeError = 'No se encontró la tarea que intentas eliminar.';
		} else {
			$eliminarTarea = true;
			$mensajeOk = 'Tarea eliminada.';
		}
	} elseif ($accion === 'alternar_estado') {
		$idTarea = (string) ($_POST['task_id'] ?? '');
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
			$mensajeOk = $tareaActualizada['status'] ? 'Tarea marcada como terminada.' : 'Tarea reabierta.';
		}
	} else {
		$mensajeError = 'La acción solicitada no es válida.';
	}

	if ($mensajeError === '' && $editarProyecto) {
		$tareas = is_readable($rutaTareas) ? json_decode(file_get_contents($rutaTareas), true) : [];
		if (!is_array($tareas)) {
			$mensajeError = 'No fue posible leer las tareas para guardar los cambios del proyecto.';
		} else {
			$idsTareasProyecto = array_fill_keys(array_filter($idsTareasProyecto), true);
			foreach ($tareas as &$tareaGlobal) {
				if (isset($idsTareasProyecto[(string) ($tareaGlobal['id'] ?? '')])) {
					$tareaGlobal['nombrep'] = $proyecto['titulo'];
				}
			}
			unset($tareaGlobal);

			$proyectos[$indiceProyecto] = $proyecto;
			$jsonProyectos = json_encode($proyectos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			$jsonTareas = json_encode($tareas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			if ($jsonProyectos === false || $jsonTareas === false || file_put_contents($rutaProyectos, $jsonProyectos, LOCK_EX) === false || file_put_contents($rutaTareas, $jsonTareas, LOCK_EX) === false) {
				$mensajeError = 'No fue posible guardar los cambios del proyecto.';
			} else {
				header('Location: editar.php?id=' . rawurlencode($idProyecto) . '&guardado=' . rawurlencode($mensajeOk));
				exit;
			}
		}
	}

	if ($mensajeError === '' && $tareaActualizada !== null) {
		$proyecto['tareas'] = $tareasProyecto;
		$proyecto['totalTareas'] = count($tareasProyecto);
		$proyectos[$indiceProyecto] = $proyecto;

		$tareas = is_readable($rutaTareas) ? json_decode(file_get_contents($rutaTareas), true) : [];
		$tareas = is_array($tareas) ? $tareas : [];
		if ($eliminarTarea) {
			$tareas = array_values(array_filter(
				$tareas,
				static fn ($tareaGlobal) => (string) ($tareaGlobal['id'] ?? '') !== (string) $tareaActualizada['id']
			));
		} else {
			$tareaEncontrada = false;
			foreach ($tareas as &$tareaGlobal) {
				if ((string) ($tareaGlobal['id'] ?? '') === (string) $tareaActualizada['id']) {
					$tareaGlobal = $tareaActualizada;
					$tareaEncontrada = true;
					break;
				}
			}
			unset($tareaGlobal);
			if (!$tareaEncontrada) {
				$tareas[] = $tareaActualizada;
			}
		}

		$jsonProyectos = json_encode($proyectos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		$jsonTareas = json_encode($tareas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if ($jsonProyectos === false || $jsonTareas === false || file_put_contents($rutaProyectos, $jsonProyectos, LOCK_EX) === false || file_put_contents($rutaTareas, $jsonTareas, LOCK_EX) === false) {
			$mensajeError = 'No fue posible guardar los cambios.';
		} else {
			header('Location: editar.php?id=' . rawurlencode($idProyecto) . '&guardado=' . rawurlencode($mensajeOk));
			exit;
		}
	}
}

if (isset($_GET['guardado'])) {
	$mensajeOk = (string) $_GET['guardado'];
}

$proyectoActual = $indiceProyecto !== null ? $proyectos[$indiceProyecto] : null;
$tareasProyecto = $proyectoActual && is_array($proyectoActual['tareas'] ?? null) ? $proyectoActual['tareas'] : [];
$completadas = count(array_filter($tareasProyecto, static fn ($tarea) => filter_var($tarea['status'] ?? false, FILTER_VALIDATE_BOOLEAN)));
$pendientes = count($tareasProyecto) - $completadas;
$escapar = static fn ($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $proyectoActual ? $escapar($proyectoActual['titulo'] ?? 'Proyecto') : 'Proyecto no encontrado' ?> - GPE</title>
	<link rel="stylesheet" href="../public/styles.css">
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
					<a href="index.php" class="btn btn-orange btn-sm fw-bold text-red active">Cerrar sesión</a>
				</div>
			</div>
		</nav>
	</header>

	<div class="d-flex dashboard-layout">
		<?php
		// editar.php no usa $active fijo; el sidebar detecta 'editar' y muestra
		// "Detalle del proyecto", "Horas cumplidas", "Gráficas Generales", "Diagrama de Gantt"
		// y añadimos los enlaces a anclas "Agregar tarea" y "Tareas del proyecto" como extraLinks.
		$active = 'editar';
		$projectId = $idProyecto;
		$extraLinks = [
			['href' => '#agregar-tarea', 'label' => 'Agregar tarea'],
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
							<div class="project-overview-actions">
								<span class="badge-status <?= $pendientes === 0 && $tareasProyecto !== [] ? 'status-completed' : 'status-in-progress' ?>">
									<?= $pendientes === 0 && $tareasProyecto !== [] ? 'Completado' : 'En curso' ?>
								</span>
								<details class="project-edit">
									<summary class="btn btn-sm btn-outline-secondary">Editar proyecto</summary>
									<form method="post" action="editar.php?id=<?= rawurlencode($idProyecto) ?>" class="project-edit-form">
										<input type="hidden" name="project_id" value="<?= $escapar($idProyecto) ?>">
										<input type="hidden" name="accion" value="editar_proyecto">
										<label>Título<input class="form-control" name="titulo" value="<?= $escapar($proyectoActual['titulo'] ?? '') ?>" required></label>
										<label>Fecha de inicio<input class="form-control" type="date" name="fechai" value="<?= $escapar($proyectoActual['fechai'] ?? '') ?>" required></label>
										<label class="project-edit-description">Descripción<textarea class="form-control" name="descripcion" rows="3" required><?= $escapar($proyectoActual['descripcion'] ?? '') ?></textarea></label>
										<label>Fecha límite<input class="form-control" type="date" name="fechat" value="<?= $escapar($proyectoActual['fechat'] ?? '') ?>" required></label>
										<button class="btn bg-success text-white border-white" type="submit">Guardar proyecto</button>
									</form>
								</details>
							</div>
						</div>
						<p class="project-description"><?= nl2br($escapar($proyectoActual['descripcion'] ?? 'Sin descripción.')) ?></p>
						<div class="project-meta">
							<span><strong>Inicio:</strong> <?= $escapar($proyectoActual['fechai'] ?? 'Sin fecha') ?></span>
							<span><strong>Fecha límite:</strong> <?= $escapar($proyectoActual['fechat'] ?? 'Sin fecha') ?></span>
						</div>
						<div class="project-progress" aria-label="Resumen de tareas">
							<div><strong><?= count($tareasProyecto) ?></strong><span>Tareas totales</span></div>
							<div><strong><?= $completadas ?></strong><span>areas terminadas</span></div>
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
									<article class="project-task <?= $terminada ? 'is-complete' : '' ?>">
										<div class="task-main">
											<span class="task-state-mark" aria-hidden="true"><?= $terminada ? '&#10003;' : '&#9675;' ?></span>
											<div class="task-content">
												<h3><?= $escapar($tarea['nombre'] ?? 'Tarea sin nombre') ?></h3>
												<p>Inicio: <?= $escapar($tarea['ifecha'] ?? 'Sin fecha') ?> <span aria-hidden="true">·</span> Límite: <?= $escapar($tarea['tfecha'] ?? 'Sin fecha') ?></p>
											</div>
										</div>
										<div class="task-details">
											<span><?= $escapar($tarea['timeslap'] ?? '0') ?> h</span>
											<span>Peso <?= $escapar($tarea['peso'] ?? '-') ?>/5</span>
										</div>
										<div class="task-actions">
											<details class="task-edit">
												<summary class="btn btn-sm btn-outline-secondary">Editar</summary>
												<form method="post" action="editar.php?id=<?= rawurlencode($idProyecto) ?>" class="task-edit-form">
													<input type="hidden" name="project_id" value="<?= $escapar($idProyecto) ?>">
													<input type="hidden" name="task_id" value="<?= $escapar($tarea['id'] ?? '') ?>">
													<input type="hidden" name="accion" value="editar">
													<label>Nombre<input class="form-control form-control-sm" name="nombre" value="<?= $escapar($tarea['nombre'] ?? '') ?>" required></label>
													<label>Inicio<input class="form-control form-control-sm" type="date" name="ifecha" value="<?= $escapar($tarea['ifecha'] ?? '') ?>" required></label>
													<label>Fecha límite<input class="form-control form-control-sm" type="date" name="tfecha" value="<?= $escapar($tarea['tfecha'] ?? '') ?>" required></label>
													<label>Peso<input class="form-control form-control-sm" type="number" name="peso" min="1" max="5" value="<?= $escapar($tarea['peso'] ?? '1') ?>" required></label>
													<label>Horas<input class="form-control form-control-sm" type="number" name="timeslap" min="1" max="120" value="<?= $escapar($tarea['timeslap'] ?? '1') ?>" required></label>
													<button class="btn text-white bg-success btn-sm border-white" type="submit">Guardar cambios</button>
												</form>
											</details>
											<form method="post" action="editar.php?id=<?= rawurlencode($idProyecto) ?>">
												<input type="hidden" name="project_id" value="<?= $escapar($idProyecto) ?>">
												<input type="hidden" name="task_id" value="<?= $escapar($tarea['id'] ?? '') ?>">
												<input type="hidden" name="accion" value="alternar_estado">
												<button class="btn btn-sm <?= $terminada ? 'btn-outline-success' : 'btn-success' ?>" type="submit"><?= $terminada ? 'Reabrir' : 'Marcar terminada' ?></button>
											</form>
											<form method="post" action="editar.php?id=<?= rawurlencode($idProyecto) ?>" onsubmit="return confirm('¿Eliminar esta tarea? Esta acción no se puede deshacer.');">
												<input type="hidden" name="project_id" value="<?= $escapar($idProyecto) ?>">
												<input type="hidden" name="task_id" value="<?= $escapar($tarea['id'] ?? '') ?>">
												<input type="hidden" name="accion" value="eliminar">
												<button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
											</form>
										</div>
									</article>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</section>

					<section class="add-task-section" id="agregar-tarea" aria-labelledby="add-task-title">
						<div class="section-heading"><div><p class="project-eyebrow">Planificación</p><h2 id="add-task-title">Agregar tarea</h2></div></div>
						<form method="post" action="editar.php?id=<?= rawurlencode($idProyecto) ?>" class="add-task-form">
							<input type="hidden" name="project_id" value="<?= $escapar($idProyecto) ?>">
							<input type="hidden" name="accion" value="agregar">
							<label>Nombre de la tarea<input class="form-control" name="nombre" placeholder="Ej. Preparar entregable" required></label>
							<label>Fecha de inicio<input class="form-control" type="date" name="ifecha" required></label>
							<label>Fecha límite<input class="form-control" type="date" name="tfecha" required></label>
							<label>Peso (1-5)<input class="form-control" type="number" name="peso" min="1" max="5" value="3" required></label>
							<label>Horas estimadas<input class="form-control" type="number" name="timeslap" min="1" max="120" value="1" required></label>
							<button class="btn text-white bg-success border-white" type="submit">Guardar Tarea</button>
						</form>
					</section>
					<?php include __DIR__ . '/resumen_graficos.php'; ?>
				</div>
			<?php endif; ?>
		</main>
	</div>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script src="../public/fechas.js"></script>
	<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
