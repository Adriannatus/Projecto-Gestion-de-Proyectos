<?php session_start(); ?> <!--guardamos la variable de inicio de seción-->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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
                        <a href="createproject.php" class="btn btn-orange btn-sm fw-bold text-white active" style="border-color: #ff6b00;">+ Añadir un Proyecto</a>
                    </div>
                    <div class="d-flex align-items-center gap-3 mx-3">
                        <a href="index.php" class="btn btn-orange btn-sm fw-bold text-red active">Cerrar sesión</a>
                    </div>
                </div>
            </div>
        </nav>
    </header> <!-- fin de la navbar -->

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
    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>