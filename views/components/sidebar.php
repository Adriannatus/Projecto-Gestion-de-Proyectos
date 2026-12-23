<?php
// Si la vista no inició la sesión, la iniciamos aquí (por seguridad).
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$escapar = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// ============================================================
//  VALIDACIÓN DEL TIPO DE USUARIO
//  tipo "0" => Líder    => inicia en liderindex.php
//  tipo "1" => Seguidor => inicia en seguidorindex.php
// ============================================================
$tipoUsuario = isset($_SESSION['tipo']) ? trim((string) $_SESSION['tipo']) : '';
$esLider = ($tipoUsuario === '0');
$urlInicio = $esLider ? 'liderindex.php' : 'seguidorindex.php';
$rolTexto  = $esLider ? 'Líder' : 'Seguidor';

// Para resaltar el enlace de la página actual en el menú.
$paginaActual = basename($_SERVER['PHP_SELF'] ?? '');
$claseActiva = static function (string $archivo) use ($paginaActual): string {
    return $paginaActual === $archivo ? 'active' : '';
};
?>
<aside class="custom-sidebar">
    <div class="nav nav-pills flex-column sidebar-nav" role="navigation" aria-label="Menú principal">

        <!-- Proyectos: apunta al dashboard según el tipo de usuario -->
        <a href="<?= $escapar($urlInicio) ?>"
           class="nav-link <?= $claseActiva('liderindex.php') . $claseActiva('seguidorindex.php') ?>"
           data-sidebar-item>Proyectos</a>

        <a href="creartarea.php" class="nav-link <?= $claseActiva('creartarea.php') ?>" data-sidebar-item>Crear Tarea</a>
        <a href="graficaproyectos.php" class="nav-link <?= $claseActiva('graficaproyectos.php') ?>" data-sidebar-item>Gráficas Generales</a>
        <a href="horasproyecto.php" class="nav-link <?= $claseActiva('horasproyecto.php') ?>" data-sidebar-item>Horas Cumplidas</a>
        <a href="graficagantt.php" class="nav-link <?= $claseActiva('graficagantt.php') ?>" data-sidebar-item>Diagrama de Gantt</a>
        <a href="reportes.php" class="nav-link <?= $claseActiva('reportes.php') ?>" data-sidebar-item>Reportes</a>

    </div>
    <div class="sidebar-footer">
        <div class="sidebar-divider"></div>
        <a href="perfil.php" class="nav-link d-flex justify-content-between align-items-center" data-sidebar-item>
            <span>Perfil (<?= $escapar($rolTexto) ?>)</span><span style="color:#ff6b00">➔</span>
        </a>
    </div>
</aside>
<script>
/* Animación de entrada escalonada (stagger) */
(function () {
    const items = document.querySelectorAll('.sidebar-nav .nav-link[data-sidebar-item]');
    items.forEach((el, i) => el.style.transitionDelay = (i * 50) + 'ms');
    requestAnimationFrame(() => items.forEach(el => el.classList.add('visible')));
})();
</script>
