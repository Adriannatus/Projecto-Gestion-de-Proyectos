<style>
    body {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    body > main,
    body > .login-card {
        margin-block: auto;
    }

    body > footer {
        margin-top: auto !important;
    }
</style>
<footer class="footer mt-5" style="align-self: stretch; padding: 1.25rem 1rem; color: #e0e0e0; background-color: #212529; font-size: 0.875rem; border-top: 2px solid #ff6b00;">    <div style="width: min(100%, 1200px); margin: 0 auto; display: flex; flex-wrap: wrap; gap: 1rem; align-items: center;">
        <div style="flex: 1 1 220px; text-align: center;">
            <a href="liderindex.php" style="color: #ff6b00; text-decoration: none; font-size: 1.5rem; font-weight: 700;">GPE</a>
            <p style="color: #adb5bd; font-size: 0.875rem; margin: 0.25rem 0 0;">Gestión y Planificación Efectiva</p>
        </div>

        <nav aria-label="Navegación del pie de página" style="flex: 1 1 220px;">
            <ul style="display: flex; flex-wrap: wrap; justify-content: center; gap: 1rem; list-style: none; margin: 0; padding: 0;">
                <li><a href="liderindex.php" style="color: #e0e0e0; text-decoration: none;">Inicio</a></li>
                <li><a href="reportes.php" style="color: #e0e0e0; text-decoration: none;">Reportes</a></li>
                <li><a href="nosotroscuando.php" style="color: #e0e0e0; text-decoration: none;">Quiénes Somos</a></li>
            </ul>
        </nav>

        <div style="flex: 1 1 220px; color: #adb5bd; text-align: center;">
            <small>&copy; <?= date('Y') ?> GPE. Todos los derechos reservados.</small>
        </div>
    </div>
</footer>