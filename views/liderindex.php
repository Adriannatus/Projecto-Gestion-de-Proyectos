<?php
require_once __DIR__ . '/../controller/acceso_proyectos.php';

if (correoSesionProyecto() === '') {
    header('Location: index.php');
    exit;
}
if (!esLiderSesionProyecto()) {
    header('Location: seguidorindex.php');
    exit;
}

if (!isset($_SESSION['csrf_compartir'])) {
    $_SESSION['csrf_compartir'] = bin2hex(random_bytes(32));
}
$tokenCompartir = $_SESSION['csrf_compartir'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../public/styles.css?v=202610051834">
    <title>Index</title>
</head>
<body class="bg-dark text-white">

    <!-- Header -->
    <header> <!-- inicio de la navbar l-->
        <nav class="navbar navbar-expand-lg navbar-dark navbar-custom px-3">
            <div class="container-fluid">
                <a class="navbar-brand" href="#">GPE</a>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link disabled" href="liderindex.php">Inicio</a></li>
                        <li class="nav-item"><a class="nav-link" href="nosotroscuando.php">Quiénes somos</a></li>
                    </ul>
                    <div class="d-flex align-items-center gap-3">
                        <a href="createproject.php" class="btn btn-orange btn-sm fw-bold text-white active action-btn action-btn--create">+ Añadir un Proyecto</a>
                        <button type="button" class="btn btn-sm fw-bold text-white action-btn action-btn--share" data-bs-toggle="modal" data-bs-target="#compartirProyectoModal">+ Agregar usuario</button>
                    </div>
                    <div class="d-flex align-items-center gap-3 mx-3">
                        <a href="index.php" class="btn btn-orange btn-sm fw-bold text-red active action-btn action-btn--logout">Cerrar sesión</a>
                    </div>
                </div>
            </div>
        </nav>
    </header> <!-- fin de la navbar -->

    <div class="modal fade" id="compartirProyectoModal" tabindex="-1" aria-labelledby="compartirProyectoTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-secondary">
                    <h2 class="modal-title fs-5" id="compartirProyectoTitulo">Dar acceso a tus proyectos</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="compartirProyectoForm">
                    <div class="modal-body">
                        <p>El usuario podrá ver todos tus proyectos al iniciar sesión con su cuenta.</p>
                        <label for="correoColaborador" class="form-label">Correo del usuario registrado</label>
                        <input type="email" class="form-control" id="correoColaborador" name="email" required autocomplete="email">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCompartir, ENT_QUOTES, 'UTF-8') ?>">
                        <div id="compartirProyectoMensaje" class="mt-3" role="status" aria-live="polite"></div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success fw-bold text-white">Conceder acceso</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- CONTENEDOR PRINCIPAL FLEX -->
    <div class="d-flex dashboard-layout">
        <?php
        $urlInicio = 'liderindex.php';
        $tipoLider = true;
        $active = 'proyectos';
        include __DIR__ . '/components/sidebar.php';
        ?>

        <!-- Main / Área del Gráfico -->
       <main class="flex-grow-1 p-4 bg-white rounded" id="containerpadre">
            <?php include __DIR__ . '/../controller/proyectos.php'; ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('compartirProyectoForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            const formulario = event.currentTarget;
            const mensaje = document.getElementById('compartirProyectoMensaje');
            const boton = formulario.querySelector('button[type="submit"]');
            mensaje.textContent = '';
            boton.disabled = true;

            try {
                const respuesta = await fetch('../controller/compartirproyecto.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        email: formulario.elements.email.value,
                        csrf_token: formulario.elements.csrf_token.value
                    })
                });
                const resultado = await respuesta.json();
                mensaje.className = `mt-3 ${resultado.status === 'ok' ? 'text-success' : 'text-danger'}`;
                mensaje.textContent = resultado.mensaje || 'No fue posible actualizar el acceso.';
                if (resultado.status === 'ok') {
                    formulario.elements.email.value = '';
                }
            } catch (error) {
                mensaje.className = 'mt-3 text-danger';
                mensaje.textContent = 'No fue posible comunicarse con el servidor. Inténtalo de nuevo.';
            } finally {
                boton.disabled = false;
            }
        });
    </script>
    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>