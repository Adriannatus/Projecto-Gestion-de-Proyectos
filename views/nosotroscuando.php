<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../public/styles.css">
    <title>Quiénes Somos - GPE</title>
    <style>
        /* Estilos generales de la vista */
        body {
            background-color: #ffffff !important;
            color: #212529 !important;
        }

        .about-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Disposición horizontal de las tarjetas */
        .cards-grid-4 {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 1.5rem !important;
            width: 100% !important;
        }

        /* Estilo individual de la tarjeta */
        .team-card-light {
            background-color: #ffffff !important;
            border: 1px solid #e0e0e0 !important;
            border-radius: 12px !important;
            padding: 1.75rem 1.25rem !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08) !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            text-align: center !important;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease !important;
        }

        .team-card-light:hover {
            transform: translateY(-5px) !important;
            border-color: #ff6b00 !important;
            box-shadow: 0 8px 20px rgba(255, 107, 0, 0.15) !important;
        }

        /* Círculo del avatar / Iniciales */
        .avatar-box-light {
            width: 75px !important;
            height: 75px !important;
            border-radius: 50% !important;
            background-color: #fff3eb !important;
            border: 2px solid #ff6b00 !important;
            color: #ff6b00 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 1.5rem !important;
            font-weight: 700 !important;
            margin-bottom: 1rem !important;
        }

        /* Textos dentro de la tarjeta */
        .member-name-light {
            font-size: 1.2rem !important;
            font-weight: 700 !important;
            color: #212529 !important;
            margin-bottom: 0.25rem !important;
        }

        .member-role-light {
            font-size: 0.85rem !important;
            font-weight: 600 !important;
            color: #ff6b00 !important;
            text-transform: uppercase !important;
            margin-bottom: 0.75rem !important;
            letter-spacing: 0.5px !important;
        }

        .member-desc-light {
            font-size: 0.9rem !important;
            color: #6c757d !important;
            margin: 0 !important;
            line-height: 1.45 !important;
        }

        /* Adaptación a pantallas pequeñas */
        @media (max-width: 991.98px) {
            .cards-grid-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }

        @media (max-width: 575.98px) {
            .cards-grid-4 {
                grid-template-columns: minmax(0, 1fr) !important;
            }
        }
    </style>
</head>
<body class="bg-white text-dark">

    <header>
        <nav class="navbar navbar-expand-lg navbar-dark navbar-custom px-3">
            <div class="container-fluid">
                <a class="navbar-brand" href="#">GPE</a>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link" href="liderindex.php">Inicio</a></li>
                        <li class="nav-item"><a class="nav-link disabled text-gray" href="nosotroscuando.php">Quiénes somos</a></li>
                    </ul>
                    <div class="d-flex align-items-center gap-3">
                        <a href="createproject.php" class="btn btn-orange btn-sm fw-bold text-white active" style="border-color: #ff6b00;">+ Add Projects</a>
                    </div>
                    <div class="d-flex align-items-center gap-3 mx-3">
                        <a href="index.php" class="btn btn-orange btn-sm fw-bold text-white active">Cerrar sesión</a>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <!-- CONTENIDO PRINCIPAL SIN SIDEBAR -->
    <main class="p-4 p-md-5">
        <div class="about-container">
            <div class="text-center mb-5">
                <h1 class="fw-bold text-dark">Nuestro Equipo</h1>
                <p class="text-secondary">Conoce a las personas detrás del desarrollo y la gestión de la plataforma</p>
            </div>

            <div class="cards-grid-4">
                
                <!-- Miembro 1 -->
                <div class="team-card-light">
                    <div class="avatar-box-light">
                        <span>AS</span>
                    </div>
                    <h3 class="member-name-light">Adrian Szinavel</h3>
                    <span class="member-role-light">Desarrollador "All-rounder"</span>
                    <p class="member-desc-light">Desarrollador backend y fronted.</p>
                </div>

                <!-- Miembro 2 -->
                <div class="team-card-light">
                    <div class="avatar-box-light">
                        <span>AP</span>
                    </div>
                    <h3 class="member-name-light">Aitton Parra</h3>
                    <span class="member-role-light">Desarrollador "All-rounder"</span>
                    <p class="member-desc-light">Desarrollador de backend y fronted.</p>
                </div>

                <!-- Miembro 3 -->
                <div class="team-card-light">
                    <div class="avatar-box-light">
                        <span>GR</span>
                    </div>
                    <h3 class="member-name-light">Gabriel Reina</h3>
                    <span class="member-role-light">Desarrollador "All-rounder"</span>
                    <p class="member-desc-light">Desarrollador de backend.</p>
                </div>

                <!-- Miembro 4 -->
                <div class="team-card-light">
                    <div class="avatar-box-light">
                        <span>SC</span>
                    </div>
                    <h3 class="member-name-light">Samuel Contreras</h3>
                    <span class="member-role-light">Desarrollador "All-rounder"</span>
                    <p class="member-desc-light">Desarrollador de fronted.</p>
                </div>

            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>