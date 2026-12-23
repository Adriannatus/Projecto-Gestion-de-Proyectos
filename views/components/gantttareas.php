<?php
/**
 * Componente reutilizable: Diagrama de Gantt de TAREAS por proyecto.
 *
 * Entrada:
 *   - $ganttProyectosCrudos (array): proyectos en el mismo formato de data/proyectos.json.
 *   - $ganttRenderizar (bool): false = solo calcular datos (para usar $datosGanttProyectos
 *     y $contadorTareasGantt antes de pintar). Por defecto true.
 *   - $ganttPrefijoIds (string): prefijo de los ids de los canvas (por defecto 'gantttareas').
 *
 * Salida calculada:
 *   - $datosGanttProyectos: un elemento por proyecto con sus tareas ya validadas.
 *   - $contadorTareasGantt: total de tareas con fechas válidas.
 */

$paletaGantt = ['#ff6b00', '#3478c5', '#36a269', '#e0a526', '#9254a8', '#32a6a6', '#5c6bc0', '#d94f70'];
$zonaGantt = new DateTimeZone('UTC');
$proyectosCrudosGantt = is_array($ganttProyectosCrudos ?? null) ? $ganttProyectosCrudos : [];
$prefijoIdsGantt = (string) ($ganttPrefijoIds ?? 'gantttareas');
$renderizarGantt = (bool) ($ganttRenderizar ?? true);
$escaparGantt = static fn ($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

/** Convierte una fecha 'Y-m-d' válida a DateTimeImmutable; devuelve null si no lo es. */
$parsearFechaGantt = static function ($fecha) use ($zonaGantt): ?DateTimeImmutable {
	if (!is_string($fecha) || $fecha === '') {
		return null;
	}
	$momento = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha, $zonaGantt);
	if (!$momento || $momento->format('Y-m-d') !== $fecha) {
		return null;
	}
	return $momento;
};

$datosGanttProyectos = [];
$contadorTareasGantt = 0;
$indiceColorGantt = 0;

foreach ($proyectosCrudosGantt as $proyectoCrudoGantt) {
	if (!is_array($proyectoCrudoGantt)) {
		continue;
	}

	$inicioProyectoGantt = $parsearFechaGantt($proyectoCrudoGantt['fechai'] ?? '');
	$finProyectoGantt = $parsearFechaGantt($proyectoCrudoGantt['fechat'] ?? '');
	if ($inicioProyectoGantt !== null && $finProyectoGantt !== null && $finProyectoGantt < $inicioProyectoGantt) {
		$inicioProyectoGantt = null;
		$finProyectoGantt = null;
	}

	$tareasGantt = [];
	$tareasCrudasGantt = is_array($proyectoCrudoGantt['tareas'] ?? null) ? $proyectoCrudoGantt['tareas'] : [];
	foreach ($tareasCrudasGantt as $tareaCrudaGantt) {
		if (!is_array($tareaCrudaGantt)) {
			continue;
		}
		$inicioTareaGantt = $parsearFechaGantt($tareaCrudaGantt['ifecha'] ?? '');
		$finTareaGantt = $parsearFechaGantt($tareaCrudaGantt['tfecha'] ?? '');
		if ($inicioTareaGantt === null || $finTareaGantt === null || $finTareaGantt < $inicioTareaGantt) {
			continue;
		}
		$tareasGantt[] = [
			'nombre' => (string) ($tareaCrudaGantt['nombre'] ?? 'Tarea sin nombre'),
			'inicio' => $inicioTareaGantt->getTimestamp() * 1000,
			'fin' => $finTareaGantt->getTimestamp() * 1000,
			'fechaInicio' => $inicioTareaGantt->format('Y-m-d'),
			'fechaFin' => $finTareaGantt->format('Y-m-d'),
			'duracion' => $inicioTareaGantt->diff($finTareaGantt)->days + 1,
			'completada' => filter_var($tareaCrudaGantt['status'] ?? false, FILTER_VALIDATE_BOOLEAN),
		];
	}

	usort($tareasGantt, static fn (array $a, array $b) => $a['inicio'] <=> $b['inicio']);
	$contadorTareasGantt += count($tareasGantt);

	$datosGanttProyectos[] = [
		'titulo' => (string) ($proyectoCrudoGantt['titulo'] ?? 'Proyecto sin título'),
		'color' => $paletaGantt[$indiceColorGantt % count($paletaGantt)],
		'periodo' => ($inicioProyectoGantt !== null && $finProyectoGantt !== null)
			? $inicioProyectoGantt->format('Y-m-d') . ' → ' . $finProyectoGantt->format('Y-m-d')
			: 'Sin fechas de proyecto válidas',
		'tareas' => $tareasGantt,
	];
	$indiceColorGantt++;
}

$datosGanttProyectosJson = json_encode($datosGanttProyectos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

if (!$renderizarGantt) {
	return;
}
?>
<style>
	.gt-section {
		margin-top: 1.5rem;
	}

	.gt-section-title {
		margin: 0 0 0.25rem;
		color: #212529;
		font-size: 1.25rem;
		font-weight: 700;
	}

	.gt-section-subtitle {
		margin: 0 0 1rem;
		color: #6c757d;
		font-size: 0.9rem;
	}

	.gt-columns {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
		gap: 1.25rem;
	}

	.gt-card {
		display: flex;
		flex-direction: column;
		min-width: 0;
		padding: 1rem;
		border: 1px solid #e8ecf1;
		border-top: 4px solid var(--gt-accent, #ff6b00);
		border-radius: 16px;
		background: #ffffff;
		box-shadow: 0 4px 16px rgba(33, 37, 41, 0.07);
		overflow: hidden;
		transition: transform 0.2s ease, box-shadow 0.2s ease;
	}

	.gt-card:hover {
		transform: translateY(-3px);
		box-shadow: 0 14px 32px rgba(33, 37, 41, 0.14);
	}

	.gt-card-head {
		display: flex;
		align-items: flex-start;
		gap: 0.65rem;
		margin: -1rem -1rem 0.9rem;
		padding: 0.85rem 1rem;
		border-bottom: 1px solid #eef1f5;
		background: linear-gradient(135deg, var(--gt-accent-soft, #fff3eb) 0%, #ffffff 80%);
	}

	.gt-dot {
		width: 12px;
		height: 12px;
		border-radius: 4px;
		flex: none;
		margin-top: 0.3rem;
		background: var(--gt-accent, #ff6b00);
		box-shadow: 0 0 0 4px var(--gt-accent-soft, rgba(255, 107, 0, 0.15));
	}

	.gt-card-head h3 {
		margin: 0;
		color: #212529;
		font-size: 1.05rem;
		font-weight: 700;
		overflow-wrap: anywhere;
	}

	.gt-period {
		margin: 0.15rem 0 0;
		color: #6c757d;
		font-size: 0.78rem;
	}

	.gt-count {
		margin-left: auto;
		flex: none;
		padding: 0.25rem 0.6rem;
		border-radius: 999px;
		background: var(--gt-accent-soft, #fff3eb);
		color: #212529;
		font-size: 0.72rem;
		font-weight: 700;
		white-space: nowrap;
	}

	.gt-canvas {
		position: relative;
	}

	.gt-card-empty {
		margin: 0;
		padding: 1.5rem 1rem;
		border: 1px dashed #ced4da;
		border-radius: 10px;
		color: #6c757d;
		text-align: center;
		font-size: 0.9rem;
	}

	.gt-fechas {
		display: grid;
		gap: 0.4rem;
		list-style: none;
		padding: 0.8rem 0 0;
		margin: 0.8rem 0 0;
		border-top: 1px dashed #e3e7ec;
	}

	.gt-fechas li {
		display: flex;
		align-items: center;
		gap: 0.5rem;
		padding: 0.4rem 0.6rem;
		border: 1px solid #ffe6d4;
		border-radius: 10px;
		background: #fff7f0;
		color: #212529;
		font-size: 0.8rem;
	}

	.gt-fechas li::before {
		content: '';
		flex: none;
		width: 8px;
		height: 8px;
		border-radius: 50%;
		background: #ff6b00;
		box-shadow: 0 0 0 3px rgba(255, 107, 0, 0.15);
	}

	.gt-fechas li.is-done {
		border-color: #d9eee3;
		background: #f2faf6;
	}

	.gt-fechas li.is-done::before {
		background: #36a269;
		box-shadow: 0 0 0 3px rgba(54, 162, 105, 0.18);
	}

	.gt-fechas .gt-task-name {
		flex: 1;
		min-width: 0;
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	.gt-fechas .gt-task-dates {
		color: #495057;
		white-space: nowrap;
		font-variant-numeric: tabular-nums;
	}

	.gt-fechas .gt-task-days {
		padding: 0.1rem 0.5rem;
		border-radius: 999px;
		background: #ffe6d4;
		color: #b94d00;
		font-size: 0.72rem;
		font-weight: 700;
		white-space: nowrap;
	}

	.gt-fechas li.is-done .gt-task-name {
		color: #6c757d;
		text-decoration: line-through;
	}

	.gt-fechas li.is-done .gt-task-days {
		background: #d9eee3;
		color: #1f7a4d;
	}

	.gt-legend {
		display: flex;
		flex-wrap: wrap;
		gap: 0.5rem 1.25rem;
		list-style: none;
		padding: 0;
		margin: 1rem 0 0;
		color: #6c757d;
		font-size: 0.82rem;
	}

	.gt-legend li {
		display: flex;
		align-items: center;
		gap: 0.4rem;
	}

	.gt-legend .gt-swatch {
		width: 18px;
		height: 11px;
		border-radius: 4px;
	}

	.gt-legend .gt-swatch-done {
		background: #36a269;
	}

	.gt-legend .gt-swatch-pending {
		background: #ff6b00;
	}

	.gt-empty {
		padding: 2.5rem 1rem;
		border: 1px dashed #ced4da;
		border-radius: 12px;
		color: #495057;
		text-align: center;
	}

	@media (max-width: 576px) {
		.gt-columns {
			grid-template-columns: 1fr;
		}
	}
</style>

<section class="gt-section" id="gantt-tareas" aria-label="Diagrama de Gantt de tareas por proyecto">
	<h2 class="gt-section-title">Cronograma por proyecto</h2>
	<p class="gt-section-subtitle">Cada columna es un proyecto y cada barra corresponde a una de sus tareas, desde su fecha de inicio hasta su fecha límite.</p>

	<?php if ($datosGanttProyectos === []): ?>
		<div class="gt-empty">No hay proyectos con tareas y fechas válidas para mostrar.</div>
	<?php else: ?>
		<div class="gt-columns">
			<?php foreach ($datosGanttProyectos as $indiceGantt => $datoProyectoGantt): ?>
				<?php $totalTareasProyectoGantt = count($datoProyectoGantt['tareas']); ?>
				<article class="gt-card" style="--gt-accent: <?= $escaparGantt($datoProyectoGantt['color']) ?>; --gt-accent-soft: <?= $escaparGantt($datoProyectoGantt['color']) ?>26">
					<header class="gt-card-head">
						<span class="gt-dot" aria-hidden="true"></span>
						<div>
							<h3 title="<?= $escaparGantt($datoProyectoGantt['titulo']) ?>"><?= $escaparGantt($datoProyectoGantt['titulo']) ?></h3>
							<p class="gt-period">Proyecto: <?= $datoProyectoGantt['periodo'] ?></p>
						</div>
						<span class="gt-count"><?= (int) $totalTareasProyectoGantt ?> <?= $totalTareasProyectoGantt === 1 ? 'tarea' : 'tareas' ?></span>
					</header>

					<?php if ($datoProyectoGantt['tareas'] === []): ?>
						<p class="gt-card-empty">Este proyecto todavía no tiene tareas con fechas válidas.</p>
					<?php else: ?>
						<div class="gt-canvas" style="height: <?= max(220, $totalTareasProyectoGantt * 46 + 70) ?>px">
							<canvas id="<?= $escaparGantt($prefijoIdsGantt) ?>-<?= (int) $indiceGantt ?>" aria-label="Tareas de <?= $escaparGantt($datoProyectoGantt['titulo']) ?> con sus fechas" role="img"></canvas>
						</div>
						<ul class="gt-fechas">
							<?php foreach ($datoProyectoGantt['tareas'] as $tareaGantt): ?>
								<li class="<?= $tareaGantt['completada'] ? 'is-done' : '' ?>">
									<span class="gt-task-name" title="<?= $escaparGantt($tareaGantt['nombre']) ?>"><?= $escaparGantt($tareaGantt['nombre']) ?></span>
									<span class="gt-task-dates"><?= $escaparGantt($tareaGantt['fechaInicio']) ?> &rarr; <?= $escaparGantt($tareaGantt['fechaFin']) ?></span>
									<span class="gt-task-days"><?= (int) $tareaGantt['duracion'] ?> d</span>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>

		<ul class="gt-legend" aria-label="Leyenda del Gantt">
			<li><span class="gt-swatch gt-swatch-done"></span> Tarea completada</li>
			<li><span class="gt-swatch gt-swatch-pending"></span> Tarea pendiente</li>
			<li>El eje horizontal muestra las fechas; el color indica el estado de cada tarea.</li>
		</ul>
	<?php endif; ?>
</section>

<?php if ($datosGanttProyectos !== []): ?>
	<?php if (empty($GLOBALS['chartJsCargado'])): $GLOBALS['chartJsCargado'] = true; ?>
		<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
	<?php endif; ?>
	<script>
		const <?= $prefijoIdsGantt ?>Data = <?= $datosGanttProyectosJson ?: '[]' ?>;

		(function () {
			const dayInMilliseconds = 24 * 60 * 60 * 1000;
			const formatDate = (timestamp) => new Date(timestamp).toLocaleDateString('es-ES', {
				timeZone: 'UTC', day: '2-digit', month: 'short', year: 'numeric'
			});
			const formatShortDate = (timestamp) => new Date(timestamp).toLocaleDateString('es-ES', {
				timeZone: 'UTC', day: '2-digit', month: 'short', year: '2-digit'
			});

			<?= $prefijoIdsGantt ?>Data.forEach((project, index) => {
				if (!project.tareas || project.tareas.length === 0) {
					return;
				}

				const canvas = document.getElementById('<?= $prefijoIdsGantt ?>-' + index);
				if (!canvas) {
					return;
				}

				const earliestDate = Math.min(...project.tareas.map((tarea) => tarea.inicio));
				const latestDate = Math.max(...project.tareas.map((tarea) => tarea.fin));

				new Chart(canvas, {
					type: 'bar',
					data: {
						labels: project.tareas.map((tarea) => tarea.nombre),
						datasets: [{
							label: 'Duración de la tarea',
							data: project.tareas.map((tarea) => [tarea.inicio, tarea.fin]),
							backgroundColor: project.tareas.map((tarea) => tarea.completada ? '#36a269' : '#ff6b00'),
							hoverBackgroundColor: project.tareas.map((tarea) => tarea.completada ? '#2c8a57' : '#e05d00'),
							borderColor: '#ffffff',
							borderWidth: 1.5,
							borderRadius: 7,
							borderSkipped: false,
							barPercentage: 0.68,
							categoryPercentage: 0.82
						}]
					},
					options: {
						indexAxis: 'y',
						responsive: true,
						maintainAspectRatio: false,
						animation: { duration: 800, easing: 'easeOutQuart' },
						plugins: {
							legend: { display: false },
							tooltip: {
								backgroundColor: '#212529',
								titleColor: '#ffffff',
								bodyColor: '#e0e0e0',
								padding: 10,
								cornerRadius: 8,
								callbacks: {
									title(items) { return project.tareas[items[0].dataIndex].nombre; },
									label(context) {
										const tarea = project.tareas[context.dataIndex];
										return ' ' + formatDate(tarea.inicio) + ' → ' + formatDate(tarea.fin) + ' (' + tarea.duracion + ' días)';
									},
									afterLabel(context) {
										return project.tareas[context.dataIndex].completada ? 'Completada' : 'Pendiente';
									}
								}
							}
						},
						scales: {
							x: {
								min: earliestDate - dayInMilliseconds,
								max: latestDate + dayInMilliseconds,
								grid: { color: 'rgba(33, 37, 41, 0.06)' },
								ticks: {
									color: '#6c757d',
									maxRotation: 0,
									autoSkip: true,
									padding: 4,
									font: { size: 9 },
									callback(value) { return formatShortDate(value); }
								},
								title: { display: true, text: 'Fechas', color: '#adb5bd', font: { weight: 'bold', size: 9 } }
							},
							y: {
								grid: { display: false },
								ticks: {
									color: '#212529',
									font: { size: 10, weight: 600 },
									callback(value) {
										const title = this.getLabelForValue(value);
										return title.length > 24 ? `${title.slice(0, 21)}...` : title;
									}
								}
							}
						}
					}
				});
			});
		})();
	</script>
<?php endif; ?>


