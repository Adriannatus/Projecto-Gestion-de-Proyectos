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

  <div class="login-card mt-4">
    <div class="login-brand">GPE</div>
    <div class="login-title active"><strong>Iniciar Sesión</strong></div>

    <form action="../controller/pase.php" method="POST">
      <!-- Usuario -->
      <div class="mb-3">
        <label for="username" class="form-label">Nombre de Usuario</label>
        <input type="text" class="form-control" id="username" name="username" placeholder="Ingresa tu usuario" required autocomplete="off">
      </div>

      <!-- Contraseña -->
      <div class="mb-4">
        <label for="password" class="form-label">Contraseña</label><!--maximo 12 minimo 8 caracteres fadsfhadsfjkl-->
        <input type="password" class="form-control" id="password" name="password" maxlength="12" minlength="8" placeholder="Ingresa tu contraseña" required>
      </div>

      <!-- Botón de Ingresar -->
      <button type="submit" class="btn btn-orange">Ingresar</button>
      <a href="register.php" class = "justify-content-center text-white"><p>Registrarse</p></a>
    </form>
  </div>

<footer style="align-self: stretch; margin-top: auto; padding: 1.25rem 1rem; color: #e0e0e0; background-color: #212529; font-size: 0.875rem">
    <div style="width: min(100%, 1200px); margin: 0 auto; display: flex; flex-wrap: wrap; gap: 1rem; align-items: center;">
        <div style="flex: 1 1 220px; color: #adb5bd; text-align: center;">
            <small>&copy; <?= date('Y') ?> GPE. Todos los derechos reservados.</small>
        </div>
    </div>
</footer>

</body>
</html>