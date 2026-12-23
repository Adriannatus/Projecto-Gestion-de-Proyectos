<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - GPE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #ffc59c;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }

    .login-card {
      background-color: #212529; /* Gris oscuro */
      color: #e0e0e0;
      border: 1px solid #3b4046;
      border-radius: 12px;
      padding: 2.5rem;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 20px 24px #353535;
    }

    .login-brand {
      color: #ffe3cf; /* Anaranjado */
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
      background-color: #cccccc;
      border: 1px solid #3b4046;
      color: #000000;
      padding: 0.75rem 1rem;
    }

    input :placeholder-shown{
        color: white;
    }

    .form-control:focus {
      background-color: #f59841;
      border-color: #ff6b00;
      color: #000000;
      box-shadow: 0 0 0 0.25rem rgba(255, 107, 0, 0.25);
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

  </style>

</head>
<body>

  <div class="login-card">
    <div class="login-brand">GPE</div>
    <div class="login-title active"><strong>Iniciar Sesión</strong></div>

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
        <input type="email" class="form-control" id="email" placeholder="Ingresa tu usuario" required autocomplete="off">
      </div>
      
      <div class="mb-4"> 
        <label for="tipo" class="form-label">tipo</label>
        <input type="number" class="form-control" id="tipo" required placeholder="Ingresa un numero de 0 a 1 solamente" name="tipo" min="0" max="1" step="1">
      </div>

      <!-- Botón de Ingresar -->
      <button type="submit" class="btn btn-orange">Ingresar</button>
    </form>
  </div>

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

<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>