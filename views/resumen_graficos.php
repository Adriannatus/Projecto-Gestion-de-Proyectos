<?php
$datosResumenGraficos = [];
$datosGraficasResumen = [
	'labels' => [],
	'tareasCompletadas' => [],
	'tareasPendientes' => [],
	'horasCumplidas' => [],
	'horasPendientes' => [],
];
$zonaHorariaGraficos = new DateTimeZone('UTC');
$proyectosParaGraficos = is_array($GLOBALS['proyectos'] ?? null) ? $GLOBALS['proyectos'] : [];

foreach ($proyectosParaGraficos as $proyectoGrafico) {
	if (!is_array($proyectoGrafico)) {
		continue;
	}

	$tareasGrafico = is_array($proyectoGrafico['tareas'] ?? null) ? $proyectoGrafico['tareas'] : [];
	$tareasCompletadasGrafico = 0;
	$tareasPendientesGrafico = 0;
	$horasCumplidasGrafico = 0.0;
	$horasPendientesGrafico = 0.0;
	foreach ($tareasGrafico as $tareaGrafico) {
		if (!is_array($tareaGrafico)) {
			continue;
		}

		$tareaCompletadaGrafico = filter_var($tareaGrafico['status'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$horasTareaGrafico = is_numeric($tareaGrafico['timeslap'] ?? null) ? (float) $tareaGrafico['timeslap'] : 0.0;
		if ($tareaCompletadaGrafico) {
			$tareasCompletadasGrafico++;
			$horasCumplidasGrafico += $horasTareaGrafico;
		} else {
			$tareasPendientesGrafico++;
			$horasPendientesGrafico += $horasTareaGrafico;
		}
	}

	$datosGraficasResumen['labels'][] = (string) ($proyectoGrafico['titulo'] ?? 'Proyecto sin titulo');
	$datosGraficasResumen['tareasCompletadas'][] = $tareasCompletadasGrafico;
	$datosGraficasResumen['tareasPendientes'][] = $tareasPendientesGrafico;
	$datosGraficasResumen['horasCumplidas'][] = $horasCumplidasGrafico;
	$datosGraficasResumen['horasPendientes'][] = $horasPendientesGrafico;

	$fechaInicioGrafico = $proyectoGrafico['fechai'] ?? '';
	$fechaFinGrafico = $proyectoGrafico['fechat'] ?? '';
	if (!is_string($fechaInicioGrafico) || !is_string($fechaFinGrafico)) {
		continue;
	}

	$inicioGrafico = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaInicioGrafico, $zonaHorariaGraficos);
	$finGrafico = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaFinGrafico, $zonaHorariaGraficos);
	if (!$inicioGrafico || !$finGrafico || $inicioGrafico->format('Y-m-d') !== $fechaInicioGrafico || $finGrafico->format('Y-m-d') !== $fechaFinGrafico || $finGrafico < $inicioGrafico) {
		continue;
	}

	$datosResumenGraficos[] = [
		'titulo' => (string) ($proyectoGrafico['titulo'] ?? 'Proyecto sin titulo'),
		'inicio' => $inicioGrafico->getTimestamp() * 1000,
		'fin' => $finGrafico->getTimestamp() * 1000,
		'duracion' => $inicioGrafico->diff($finGrafico)->days + 1,
	];
}

$datosResumenGraficosJson = json_encode($datosResumenGraficos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$datosGraficasResumenJson = json_encode($datosGraficasResumen, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<section class="project-charts mt-4" aria-label="Graficos de proyectos">
	<article class="project-chart-panel">
		<h2>Duración por proyecto</h2>
		<div class="project-chart-canvas">
			<canvas id="project-duration-summary" aria-label="Duracion planificada por proyecto en dias" role="img"></canvas>
		</div>
		<p class="project-chart-empty" id="project-duration-empty" hidden>No hay proyectos con fechas validas para mostrar.</p>
	</article>
	<article class="project-chart-panel">
		<h2>Calendario de proyectos</h2>
		<div class="project-chart-canvas">
			<canvas id="project-gantt-summary" aria-label="Fechas de inicio y finalizacion de proyectos" role="img"></canvas>
		</div>
		<p class="project-chart-empty" id="project-gantt-empty" hidden>No hay proyectos con fechas validas para mostrar.</p>
	</article>
	<article class="project-chart-panel">
		<h2>Tareas por proyecto (completadas vs. pendientes)</h2>
		<div class="project-chart-canvas">
			<canvas id="project-tasks-summary" aria-label="Tareas completadas y pendientes por proyecto" role="img"></canvas>
		</div>
	</article>
	<article class="project-chart-panel">
		<h2>Horas por proyecto (cumplidas vs. pendientes)</h2>
		<div class="project-chart-canvas">
			<canvas id="project-hours-summary" aria-label="Horas cumplidas y pendientes por proyecto" role="img"></canvas>
		</div>
	</article>
</section>
<?php if (empty($GLOBALS['chartJsCargado'])): $GLOBALS['chartJsCargado'] = true; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<?php endif; ?>
<script>
	const summaryProjects = <?= $datosResumenGraficosJson ?: '[]' ?>;
	const summaryChartData = <?= $datosGraficasResumenJson ?: '{}' ?>;
	const summaryColors = ['#ff6b00', '#3478c5', '#36a269', '#e0a526', '#9254a8', '#d94f70', '#32a6a6'];

	if (summaryProjects.length === 0) {
		document.getElementById('project-duration-summary').hidden = true;
		document.getElementById('project-gantt-summary').hidden = true;
		document.getElementById('project-duration-empty').hidden = false;
		document.getElementById('project-gantt-empty').hidden = false;
	} else {
		const formatSummaryDate = (timestamp) => new Date(timestamp).toLocaleDateString('es-ES', { timeZone: 'UTC' });
		const totalDuration = summaryProjects.reduce((total, project) => total + project.duracion, 0);

		new Chart(document.getElementById('project-duration-summary'), {
			type: 'pie',
			data: {
				labels: summaryProjects.map((project) => project.titulo),
				datasets: [{
					data: summaryProjects.map((project) => project.duracion),
					backgroundColor: summaryProjects.map((project, index) => summaryColors[index % summaryColors.length]),
					borderColor: '#ffffff',
					borderWidth: 1,
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				plugins: {
					legend: { position: 'bottom', labels: { boxWidth: 10, padding: 8, font: { size: 10 } } },
					tooltip: {
						callbacks: {
							label(context) {
								const project = summaryProjects[context.dataIndex];
								const percentage = (project.duracion / totalDuration * 100).toFixed(1);
								return `${project.titulo}: ${project.duracion} dias (${percentage}%)`;
							}
						}
					}
				}
			}
		});

		const dayInMilliseconds = 24 * 60 * 60 * 1000;
		const earliestDate = Math.min(...summaryProjects.map((project) => project.inicio));
		const latestDate = Math.max(...summaryProjects.map((project) => project.fin));

		new Chart(document.getElementById('project-gantt-summary'), {
			type: 'bar',
			data: {
				labels: summaryProjects.map((project) => project.titulo),
				datasets: [{
					data: summaryProjects.map((project) => [project.inicio, project.fin]),
					backgroundColor: 'rgba(255, 107, 0, 0.75)',
					borderColor: '#c65300',
					borderWidth: 1,
					borderRadius: 3,
					barPercentage: 0.65,
				}]
			},
			options: {
				indexAxis: 'y',
				responsive: true,
				maintainAspectRatio: false,
				plugins: {
					legend: { display: false },
					tooltip: {
						callbacks: {
							title(items) { return summaryProjects[items[0].dataIndex].titulo; },
							label(context) {
								const project = summaryProjects[context.dataIndex];
								return `${formatSummaryDate(project.inicio)} - ${formatSummaryDate(project.fin)}`;
							}
						}
					}
				},
				scales: {
					x: {
						min: earliestDate - dayInMilliseconds,
						max: latestDate + dayInMilliseconds,
						ticks: { callback(value) { return formatSummaryDate(value); }, font: { size: 9 } },
					},
					y: {
						ticks: {
							font: { size: 9 },
							callback(value) {
								const title = this.getLabelForValue(value);
								return title.length > 18 ? `${title.slice(0, 15)}...` : title;
							}
						}
					}
				}
			}
		});
	}

	new Chart(document.getElementById('project-tasks-summary'), {
		type: 'bar',
		data: {
			labels: summaryChartData.labels,
			datasets: [
				{ label: 'Completadas', data: summaryChartData.tareasCompletadas, backgroundColor: '#3478c5', borderRadius: 4, stack: 'tareas' },
				{ label: 'Pendientes', data: summaryChartData.tareasPendientes, backgroundColor: '#e0a526', borderRadius: 4, stack: 'tareas' }
			]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			plugins: {
				legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } }
			},
			scales: {
				x: { stacked: true, grid: { display: false }, ticks: { color: '#212529', font: { size: 10 }, maxRotation: 45, minRotation: 0 } },
				y: { stacked: true, beginAtZero: true, grid: { color: 'rgba(0, 0, 0, 0.06)' }, ticks: { color: '#6c757d', precision: 0 }, title: { display: true, text: 'Tareas', color: '#6c757d' } }
			}
		}
	});

	new Chart(document.getElementById('project-hours-summary'), {
		type: 'bar',
		data: {
			labels: summaryChartData.labels,
			datasets: [
				{ label: 'Cumplidas', data: summaryChartData.horasCumplidas, backgroundColor: '#36a269', borderRadius: 4, stack: 'horas' },
				{ label: 'Pendientes', data: summaryChartData.horasPendientes, backgroundColor: '#ff6b00', borderRadius: 4, stack: 'horas' }
			]
		},
		options: {
			indexAxis: 'y',
			responsive: true,
			maintainAspectRatio: false,
			plugins: {
				legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } }
			},
			scales: {
				x: { stacked: true, beginAtZero: true, grid: { color: 'rgba(0, 0, 0, 0.06)' }, ticks: { color: '#6c757d' }, title: { display: true, text: 'Horas', color: '#6c757d' } },
				y: { stacked: true, grid: { display: false }, ticks: { color: '#212529', font: { size: 10 } } }
			}
		}
	});
</script>
