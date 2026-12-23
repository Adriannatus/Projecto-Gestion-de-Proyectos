<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Crear cuenta - GPE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background:
        radial-gradient(ellipse at top, rgba(255, 107, 0, 0.12), transparent 55%),
        #212529;
      color: #e0e0e0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }

    .login-card {
      background-color: #2c3036;
      color: #e0e0e0;
      border: 1px solid #3b4046;
      border-radius: 12px;
      padding: 2.5rem;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.38);
    }

    .login-brand {
      color: #ff6b00;
      font-weight: bold;
      font-size: 2rem;
      text-align: center;
      margin-bottom: 0.5rem;
    }

    .login-title {
      text-align: center;
      font-size: 1rem;
      color: #ffffff;
      margin-bottom: 1.8rem;
    }

    .form-control {
      background-color: #343a40;
      border: 1px solid #3b4046;
      color: #ffffff;
      padding: 0.75rem 1rem;
    }

    .form-control::placeholder {
      color: #adb5bd;
    }

    .form-control:focus {
      background-color: #343a40;
      border-color: #ff6b00;
      color: #ffffff;
      box-shadow: 0 0 0 0.25rem rgba(255, 107, 0, 0.25);
    }
    
    select.form-control option {
      background-color: #343a40;
      color: #ffffff;
    }

    .form-label {
      font-weight: 500;
      font-size: 0.9rem;
      color: #cbd5e1;
    }

    .btn-orange {
      background-color: #ff6b00;
      color: #ffffff;
      font-weight: bold;
      padding: 0.75rem;
      border: none;
      width: 100%;
      border-radius: 6px;
      transition: background-color 0.2s ease;
    }

    .btn-orange:hover {
      background-color: #e05d00;
      color: #ffffff;
    }

    .login-card a {
      color: #ff9a52 !important;
      text-decoration: none;
    }

    .login-card a:hover {
      color: #ffffff !important;
      text-decoration: underline;
    }

  </style>
  <link rel="stylesheet" href="../public/styles.css?v=202610051826">
</head>
<body class="auth-page">
  <main class="auth-layout">
    <section class="auth-intro" aria-labelledby="auth-heading">
      <a class="auth-brand" href="index.php" aria-label="GPE, inicio">GPE</a>
      <p class="auth-eyebrow">Gestión de proyectos</p>
      <h1 id="auth-heading">Empieza a planificar mejor.</h1>
      <p>Crea tu cuenta, organiza proyectos y trabaja con las personas que hacen equipo contigo.</p>
    </section>

    <section class="auth-card" aria-labelledby="form-heading">
      <p class="auth-eyebrow">Únete a GPE</p>
      <h2 id="form-heading">Crear cuenta</h2>
      <p class="auth-description">Completa tus datos para comenzar.</p>

    <form action="" method="POST">
      <!-- Usuario -->
      <div class="mb-3">
        <label for="username" class="form-label">Nombre de usuario</label>
        <input type="text" class="form-control" id="username" placeholder="Ingresa tu usuario" required autocomplete="off">
      </div>


      <!-- Contraseña -->
      <div class="mb-4">
        <label for="password" class="form-label">Contraseña</label> <!--maximo 12 minimo 8 caracteres fadsfhadsfjkl-->
        <input type="password" class="form-control" id="password" minlength="8" maxlength="12" placeholder="Ingresa tu contraseña" required>
      </div>

      
      <div class="mb-4">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" placeholder="manolito@gmail.com" required autocomplete="off">
      </div>
      
      <div class="mb-4">
        <label for="tipo" class="form-label">Tipo de cuenta</label>
        <select class="form-control" id="tipo" name="tipo" required>
          <option value="" selected disabled>Selecciona un tipo de cuenta</option>
          <option value="0">Líder de proyecto</option>
          <option value="1">Colaborador</option>
        </select>
      </div>

      <!-- Botón de Ingresar -->
      <button type="submit" class="btn auth-submit w-100">Crear cuenta</button>
      <p class="auth-links">¿Ya tienes una cuenta? <a href="index.php">Iniciar sesión</a></p>
    </form>
    </section>
  </main>

  <script type="module">
  import { usuario } from '../models/usuario.js';

  const form = document.querySelector('form');

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;
    const email = document.getElementById('email').value;
    const tipo = document.getElementById('tipo').value;

    const newUser = new usuario(username, password, email, tipo);

    // 1. Envía los datos al controlador PHP
    const respuesta = await fetch('../controller/controlleruser.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: newUser.aJSON()
    });

    const resultado = await respuesta.json();

    // 2. Si PHP confirmó que se guardó correctamente, rediriges a index.php
    if (resultado.status === 'ok') {
      window.location.href = 'index.php'; // <--- Redirección por JavaScript
    } else {
      alert('Hubo un error al guardar el usuario.');
    }
  });
</script>

  <footer class="auth-footer">
    <small>&copy; <?= date('Y') ?> GPE. Todos los derechos reservados.</small>
  </footer>
</body>
</html>