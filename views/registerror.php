<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Error de inicio de sesión - GPE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../public/styles.css?v=202610051826">
</head>
<body class="auth-page">
  <main class="auth-layout">
    <section class="auth-intro" aria-labelledby="auth-heading">
      <a class="auth-brand" href="index.php" aria-label="GPE, inicio">GPE</a>
      <p class="auth-eyebrow">Gestión de proyectos</p>
      <h1 id="auth-heading">Tus proyectos, nuestras ideas</h1>
      <p>Organiza el trabajo, sigue el avance y colabora con tu equipo desde un solo lugar.</p>
    </section>

    <section class="auth-card" aria-labelledby="form-heading">
      <p class="auth-eyebrow">No se pudo iniciar sesión</p>
      <h2 id="form-heading">Revisa tus datos</h2>
      <p class="auth-description">El usuario o la contraseña no son correctos. Inténtalo de nuevo.</p>

      <div class="auth-error" role="alert">
        Error de autenticación. Comprueba tu nombre de usuario y contraseña.
      </div>

      <form action="../controller/pase.php" method="POST">
        <div class="mb-3">
          <label for="username" class="form-label">Nombre de usuario</label>
          <input type="text" class="form-control" id="username" name="username" placeholder="Ingresa tu usuario" required autocomplete="username">
        </div>

        <div class="mb-4">
          <label for="password" class="form-label">Contraseña</label>
          <input type="password" class="form-control" id="password" name="password" minlength="8" maxlength="12" placeholder="Ingresa tu contraseña" required autocomplete="current-password">
        </div>

        <button type="submit" class="btn auth-submit w-100">Volver a intentar</button>
        <p class="auth-links">¿Aún no tienes cuenta? <a href="register.php">Crear cuenta</a></p>
      </form>
    </section>
  </main>

  <footer class="auth-footer">
    <small>&copy; <?= date('Y') ?> GPE. Todos los derechos reservados.</small>
  </footer>
</body>
</html>
