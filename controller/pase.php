<?php
// IMPORTANTE: este archivo DEBE empezar con "<?php" sin espacios ni líneas
// en blanco antes, porque si se envía cualquier salida antes de session_start()
// el navegador no guarda la sesión (error "headers already sent").
session_start();

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header('Location: ../views/registerror.php');
    exit;
}

$ruta = __DIR__ . '/../data/usuarios.json';
if (!file_exists($ruta)) {
    die('El archivo de usuarios no existe.');
}

$usuarios = json_decode(file_get_contents($ruta), true);
if (!is_array($usuarios)) {
    $usuarios = [];
}

foreach ($usuarios as $user) {
    if (!is_array($user)) {
        continue;
    }

    $name = (string) ($user['name'] ?? '');
    $pass = (string) ($user['password'] ?? '');
    $contrasenaValida = !empty(password_get_info($pass)['algo'])
        ? password_verify($password, $pass)
        : hash_equals($pass, $password);

    // Acepta los registros antiguos en texto plano y los hashes creados al cambiar contraseña.
    if ($name === $username && $contrasenaValida) {
        // tipo "0" = líder, tipo "1" = seguidor
        $tipo = (string) ($user['tipo'] ?? '1');
        if ($tipo !== '0' && $tipo !== '1') {
            $tipo = '1';
        }

        $_SESSION['tipo'] = $tipo;
        $_SESSION['user'] = [
            'name'  => $name,
            'email' => (string) ($user['email'] ?? ''),
            'tipo'  => $tipo,
        ];
        $_SESSION['email'] = (string) ($user['email'] ?? '');

        $destino = ($tipo === '0') ? '../views/liderindex.php' : '../views/seguidorindex.php';
        header('Location: ' . $destino);
        exit;
    }
}

header('Location: ../views/registerror.php');
exit;
