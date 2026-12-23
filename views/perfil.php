<?php
require_once __DIR__ . '/../controller/acceso_proyectos.php';

$correoSesion = correoSesionProyecto();
if ($correoSesion === '') {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['csrf_perfil'])) {
    $_SESSION['csrf_perfil'] = bin2hex(random_bytes(32));
}
$tokenPerfil = $_SESSION['csrf_perfil'];

$rutaUsuarios = __DIR__ . '/../data/usuarios.json';
$contenidoUsuarios = is_readable($rutaUsuarios) ? file_get_contents($rutaUsuarios) : false;
$usuarios = $contenidoUsuarios !== false ? json_decode($contenidoUsuarios, true) : [];
$usuarioActual = null;
if (is_array($usuarios)) {
    foreach ($usuarios as $usuario) {
        if (is_array($usuario) && strtolower(trim((string) ($usuario['email'] ?? ''))) === $correoSesion) {
            $usuarioActual = $usuario;
            break;
        }
    }
}
if ($usuarioActual === null) {
    http_response_code(404);
    exit('No se encontró la cuenta de la sesión actual.');
}

$nombreVal  = htmlspecialchars($usuarioActual['name'] ?? '', ENT_QUOTES, 'UTF-8');
$emailVal   = htmlspecialchars($usuarioActual['email'] ?? '', ENT_QUOTES, 'UTF-8');
$bioVal     = htmlspecialchars($usuarioActual['bio'] ?? '¡Hola! Estoy usando GPE para gestionar mis proyectos.', ENT_QUOTES, 'UTF-8');
$roleVal    = htmlspecialchars($usuarioActual['role'] ?? ((string) ($usuarioActual['tipo'] ?? '') === '0' ? 'Líder de Proyecto' : 'Colaborador'), ENT_QUOTES, 'UTF-8');
$avatarVal  = htmlspecialchars($usuarioActual['avatar'] ?? 'https://via.placeholder.com/150', ENT_QUOTES, 'UTF-8');
$urlInicio  = esLiderSesionProyecto() ? 'liderindex.php' : 'seguidorindex.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <title>Editar Perfil - GPE</title>
    <style>
        body { background-color: #f8f9fa; color: #212529; font-family: system-ui, -apple-system, sans-serif; }
        .navbar-custom { background-color: #212529; }
        .btn-orange { background-color: #ff6b00; border-color: #ff6b00; color: #ffffff; font-weight: bold; }
        .btn-orange:hover { background-color: #e05e00; color: #ffffff; }
        .btn.action-btn { border-width: 1px; border-style: solid; transition: box-shadow 0.15s ease; }
        .btn.action-btn.action-btn--logout { border-color: #dc3545; }
        .btn.action-btn--logout:hover, .btn.action-btn--logout:focus-visible { box-shadow: 0 0 0 2px #dc3545; }
        .btn.btn-outline-light.action-btn:hover, .btn.btn-outline-light.action-btn:focus-visible { background-color: transparent; color: inherit; }
        @media (prefers-reduced-motion: reduce) { .btn.action-btn { transition: none; } }

        .profile-container { display: grid; grid-template-columns: 320px 1fr; gap: 24px; max-width: 1100px; margin: 30px auto; padding: 0 16px; }
        .profile-sidebar { background-color: #ffffff; border: 1px solid #e0e0e0; border-radius: 12px; padding: 24px; display: flex; flex-direction: column; align-items: center; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .avatar-wrapper { position: relative; margin-bottom: 16px; }
        .profile-avatar { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 3px solid #ff6b00; }
        .btn-change-photo { position: absolute; bottom: 0; right: 0; background-color: #ff6b00; color: white; border: none; border-radius: 50%; width: 38px; height: 38px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        
        .profile-content { background-color: #ffffff; border: 1px solid #e0e0e0; border-radius: 12px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .form-label { font-weight: 600; color: #495057; }

        @media (max-width: 768px) { .profile-container { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <header>
        <nav class="navbar navbar-expand-lg navbar-dark navbar-custom px-3">
            <div class="container-fluid">
                <a class="navbar-brand" href="#">GPE</a>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link" href="liderindex.php">Inicio</a></li>
                        <li class="nav-item"><a class="nav-link" href="nosotroscuando.php">Quiénes somos</a></li>
                    </ul>>
                    <div class="d-flex align-items-center gap-3 mx-3">
                        <a href="index.php" class="btn btn-orange btn-sm fw-bold text-white active action-btn action-btn--logout">Cerrar sesión</a>
                    </div>
                </div>
            </div>
        </nav>
    </header> <!-- fin de la navbar -->
    </header>

    <!-- Elemento Oculto para Cargar la Foto -->
    <input type="file" id="input-avatar" accept="image/*" style="display: none;">

    <div class="profile-container">
        <!-- Columna Izquierda: Vista Previa de la Tarjeta -->
        <aside class="profile-sidebar">
            <div class="avatar-wrapper">
                <img id="img-avatar" src="<?= $avatarVal ?>" alt="Foto de perfil" class="profile-avatar">
                <button class="btn-change-photo" id="btn-foto" type="button" title="Cambiar foto">📷</button>
            </div>
            <h3 class="fw-bold mb-1" id="preview-name"><?= $nombreVal ?></h3>
            <span class="text-muted mb-2" id="preview-email"><?= $emailVal ?></span>
            <span class="badge bg-warning text-dark mb-3" id="preview-role"><?= $roleVal ?></span>
            <small class="text-muted text-center">Haz clic en la cámara para cambiar la foto de perfil.</small>
        </aside>

        <!-- Columna Derecha: Formulario Editable para Sobrescribir Datos -->
        <main class="profile-content">
            <h3 class="fw-bold mb-4 border-bottom pb-2">Editar Información de Cuenta</h3>
            
            <form id="form-perfil">
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre de Usuario</label>
                    <input type="text" class="form-control" id="nombre" value="<?= $nombreVal ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Correo Electrónico</label>
                    <input type="email" class="form-control" id="email" value="<?= $emailVal ?>" required autocomplete="email">
                    <small class="text-muted">Tus proyectos y colaboraciones se actualizarán al cambiar el correo.</small>
                </div>

                <div class="mb-3">
                    <label for="contrasena" class="form-label">Nueva contraseña</label>
                    <input type="password" class="form-control" id="contrasena" minlength="8" maxlength="12" autocomplete="new-password">
                    <small class="text-muted">Déjala vacía para conservar la contraseña actual. Debe tener entre 8 y 12 caracteres.</small>
                </div>

                <div class="mb-3">
                    <label for="confirmar-contrasena" class="form-label">Confirmar nueva contraseña</label>
                    <input type="password" class="form-control" id="confirmar-contrasena" minlength="8" maxlength="12" autocomplete="new-password">
                </div>

                <div class="mb-3">
                    <label for="role" class="form-label">Rol / Cargo</label>
                    <input type="text" class="form-control" id="role" value="<?= $roleVal ?>">
                </div>

                <div class="mb-3">
                    <label for="bio" class="form-label">Biografía / Sobre mí</label>
                    <textarea class="form-control" id="bio" rows="4"><?= $bioVal ?></textarea>
                </div>

                <input type="hidden" id="csrf-token" value="<?= htmlspecialchars($tokenPerfil, ENT_QUOTES, 'UTF-8') ?>">
                <div id="mensaje-perfil" class="mb-3" role="status" aria-live="polite"></div>
                <button type="submit" class="btn btn-orange w-100 py-2 fs-5">Guardar cambios</button>
            </form>
        </main>
    </div>

    <script>
        const btnFoto = document.getElementById('btn-foto');
        const inputAvatar = document.getElementById('input-avatar');
        const imgAvatar = document.getElementById('img-avatar');
        const formPerfil = document.getElementById('form-perfil');

        // 1. Abrir selector de archivos al hacer clic en la cámara
        btnFoto.addEventListener('click', () => inputAvatar.click());

        // 2. Previsualizar la foto en pantalla y convertir a Base64
        let avatarBase64 = <?= json_encode($usuarioActual['avatar'] ?? 'https://via.placeholder.com/150', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        inputAvatar.addEventListener('change', (e) => {
            const archivo = e.target.files[0];
            if (archivo) {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    avatarBase64 = evt.target.result;
                    imgAvatar.src = avatarBase64;
                };
                reader.readAsDataURL(archivo);
            }
        });

        // 3. Sobrescribir en la base de datos (usuarios.json) al presionar Guardar
        formPerfil.addEventListener('submit', async (e) => {
            e.preventDefault();

            const datosActualizados = {
                name: document.getElementById('nombre').value,
                email: document.getElementById('email').value,
                role: document.getElementById('role').value,
                bio: document.getElementById('bio').value,
                avatar: avatarBase64,
                password: document.getElementById('contrasena').value,
                password_confirm: document.getElementById('confirmar-contrasena').value,
                csrf_token: document.getElementById('csrf-token').value
            };
            const mensaje = document.getElementById('mensaje-perfil');
            const botonGuardar = formPerfil.querySelector('button[type="submit"]');
            mensaje.textContent = '';
            botonGuardar.disabled = true;

            try {
                const respuesta = await fetch('../controller/updateprofile.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(datosActualizados)
                });

                const resultado = await respuesta.json();

                if (resultado.status === 'ok') {
                    mensaje.className = 'mb-3 text-success';
                    mensaje.textContent = resultado.mensaje;
                    // Actualizar textos de la tarjeta en tiempo real
                    document.getElementById('preview-name').textContent = datosActualizados.name;
                    document.getElementById('preview-email').textContent = datosActualizados.email;
                    document.getElementById('preview-role').textContent = datosActualizados.role;
                    document.getElementById('contrasena').value = '';
                    document.getElementById('confirmar-contrasena').value = '';
                } else {
                    mensaje.className = 'mb-3 text-danger';
                    mensaje.textContent = resultado.mensaje || 'No fue posible actualizar el perfil.';
                }
            } catch (error) {
                console.error('Error al guardar:', error);
                mensaje.className = 'mb-3 text-danger';
                mensaje.textContent = 'Ocurrió un error al intentar comunicar con el servidor.';
            } finally {
                botonGuardar.disabled = false;
            }
        });
    </script>
    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>