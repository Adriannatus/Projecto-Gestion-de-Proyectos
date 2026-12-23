<?php
require_once __DIR__ . '/acceso_proyectos.php';

$rutaProyectos = __DIR__ . '/../data/proyectos.json';
$contenidoProyectos = is_readable($rutaProyectos) ? file_get_contents($rutaProyectos) : false;
$proyectos = $contenidoProyectos !== false ? json_decode($contenidoProyectos, true) : [];
$proyectos = is_array($proyectos) ? $proyectos : [];
$proyectos = filtrarProyectosVisibles($proyectos);
$mostrarEditar = $mostrarEditar ?? (isset($_SESSION['tipo']) && (string) $_SESSION['tipo'] === '0');
?>

<div class="projects-grid">
    <?php if ($proyectos === []): ?>
        <p class="projects-empty">No hay proyectos guardados.</p>
    <?php else: ?>
        <?php foreach ($proyectos as $indice => $proyecto): ?>
            <?php
            $tareas = isset($proyecto['tareas']) && is_array($proyecto['tareas']) ? $proyecto['tareas'] : [];
            $tareasListas = count(array_filter(
                $tareas,
                // Comprueba si la tarea está marcada como completada.
                static fn ($tarea) => filter_var($tarea['status'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ));
            $tareasPendientes = count($tareas) - $tareasListas;
            $finalizado = $tareas !== [] && $tareasListas === count($tareas);
            $titulo = htmlspecialchars((string) ($proyecto['titulo'] ?? 'Proyecto sin título'), ENT_QUOTES, 'UTF-8');
            $idProyecto = rawurlencode((string) ($proyecto['id'] ?? $indice));
            $labels = array_map(
                // Obtiene el nombre de cada tarea para el gráfico.
                static fn ($tarea, $numero) => (string) ($tarea['nombre'] ?? 'Tarea ' . ($numero + 1)),
                $tareas,
                array_keys($tareas)
            );
            $horas = array_map(
                // Convierte las horas estimadas de cada tarea a número.
                static fn ($tarea) => is_numeric($tarea['timeslap'] ?? null) ? (float) $tarea['timeslap'] : 0,
                $tareas
            );
            if ($tareas === []) {
                $labels = ['Sin tareas'];
                $horas = [0];
            }
            $puedeEditarProyecto = proyectoEditableParaSesion($proyecto);
            ?>
            <article class="project-card my-3">
                <div class="project-header">
                    <h5 class="project-title"><?= $titulo ?></h5>
                    <span class="badge-status <?= $finalizado ? 'status-completed' : 'status-in-progress' ?>">
                        Status: <?= $finalizado ? 'Finalizado' : 'En Curso' ?>
                    </span>
                </div>

                <div class="chart-container">
                    <canvas
                        id="projectChart-<?= (int) $indice ?>"
                        class="project-chart"
                        data-labels="<?= htmlspecialchars((string) json_encode($labels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"
                        data-hours="<?= htmlspecialchars((string) json_encode($horas), ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="Horas estimadas por tarea de <?= $titulo ?>"
                        role="img"
                    ></canvas>
                </div>

                <div class="project-footer">
                    <div class="project-actions">
                        <a href="verproyecto.php?id=<?= htmlspecialchars($idProyecto, ENT_QUOTES, 'UTF-8') ?>" class="btn-ver">VER</a>
                        <a href="horasproyecto.php?id=<?= htmlspecialchars($idProyecto, ENT_QUOTES, 'UTF-8') ?>" class="btn-ver">Horas</a>
                        <?php if ($mostrarEditar && $puedeEditarProyecto): ?>
                            <a href="editar.php?id=<?= htmlspecialchars($idProyecto, ENT_QUOTES, 'UTF-8') ?>" class="btn-ver" style="background-color: #ff0062">Editar</a>
                        <?php endif; ?>
                    </div>
                    <div class="tasks-info">
                        <span class="task-badge tc">Tareas Listas: <?= $tareasListas ?></span>
                        <span class="task-badge tp">Tareas Faltantes: <?= $tareasPendientes ?></span>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Crea un gráfico para cada proyecto mostrado.
    document.querySelectorAll('.project-chart').forEach((canvas) => {
        const context = canvas.getContext('2d');
        const gradient = context.createLinearGradient(0, 0, 0, 200);
        gradient.addColorStop(0, 'rgba(255, 107, 0, 0.35)');
        gradient.addColorStop(1, 'rgba(255, 107, 0, 0)');

        new Chart(context, {
            type: 'line',
            data: {
                labels: JSON.parse(canvas.dataset.labels),
                datasets: [{
                    label: 'Horas estimadas',
                    data: JSON.parse(canvas.dataset.hours),
                    borderColor: '#ff6b00',
                    backgroundColor: gradient,
                    borderWidth: 2,
                    fill: true,
                    tension: 0.25,
                    pointBackgroundColor: '#ff6b00',
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: {
                        title: { display: true, text: 'Tareas', color: '#a0a0a0', font: { weight: 'bold' } },
                        grid: { color: '#2c3036' },
                        ticks: { color: '#a0a0a0' }
                    },
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: 'Horas', color: '#a0a0a0', font: { weight: 'bold' } },
                        grid: { color: '#2c3036' },
                        ticks: { color: '#a0a0a0' }
                    }
                }
            }
        });
    });
</script>
