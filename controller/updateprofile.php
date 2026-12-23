<?php
require_once __DIR__ . '/acceso_proyectos.php';

header('Content-Type: application/json; charset=utf-8');

$responder = static function (int $codigo, array $respuesta): void {
    http_response_code($codigo);
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    $responder(405, ['status' => 'error', 'mensaje' => 'Método no permitido.']);
}

$datosNuevos = json_decode(file_get_contents('php://input'), true);
if (!is_array($datosNuevos)) {
    $responder(422, ['status' => 'error', 'mensaje' => 'No se recibieron datos válidos.']);
}

$tokenSesion = (string) ($_SESSION['csrf_perfil'] ?? '');
$tokenRecibido = (string) ($datosNuevos['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
    $responder(403, ['status' => 'error', 'mensaje' => 'La solicitud expiró. Recarga la página e inténtalo de nuevo.']);
}

$correoActual = correoSesionProyecto();
if ($correoActual === '') {
    $responder(403, ['status' => 'error', 'mensaje' => 'Inicia sesión para actualizar tu perfil.']);
}

$nombre = trim((string) ($datosNuevos['name'] ?? ''));
$correoNuevo = strtolower(trim((string) ($datosNuevos['email'] ?? '')));
$contrasenaNueva = (string) ($datosNuevos['password'] ?? '');
$confirmacionContrasena = (string) ($datosNuevos['password_confirm'] ?? '');

if ($nombre === '' || !filter_var($correoNuevo, FILTER_VALIDATE_EMAIL)) {
    $responder(422, ['status' => 'error', 'mensaje' => 'Ingresa un nombre y un correo electrónico válidos.']);
}

if ($contrasenaNueva !== '' && (strlen($contrasenaNueva) < 8 || strlen($contrasenaNueva) > 12)) {
    $responder(422, ['status' => 'error', 'mensaje' => 'La contraseña debe tener entre 8 y 12 caracteres.']);
}

if ($contrasenaNueva !== '' && !hash_equals($contrasenaNueva, $confirmacionContrasena)) {
    $responder(422, ['status' => 'error', 'mensaje' => 'La confirmación de contraseña no coincide.']);
}

$rutaUsuarios = __DIR__ . '/../data/usuarios.json';
$contenidoUsuarios = is_readable($rutaUsuarios) ? file_get_contents($rutaUsuarios) : false;
$usuarios = $contenidoUsuarios !== false ? json_decode($contenidoUsuarios, true) : null;
if (!is_array($usuarios)) {
    $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible leer el archivo de usuarios.']);
}

$indiceUsuario = null;
foreach ($usuarios as $indice => $usuario) {
    if (!is_array($usuario)) {
        continue;
    }

    $correoUsuario = strtolower(trim((string) ($usuario['email'] ?? '')));
    if ($correoUsuario === $correoNuevo && $correoUsuario !== $correoActual) {
        $responder(409, ['status' => 'error', 'mensaje' => 'Ese correo ya está asociado a otra cuenta.']);
    }
    if ($correoUsuario === $correoActual) {
        $indiceUsuario = $indice;
    }
}

if ($indiceUsuario === null) {
    $responder(404, ['status' => 'error', 'mensaje' => 'No se encontró la cuenta de la sesión actual.']);
}

$correoCambio = $correoNuevo !== $correoActual;
$rutaProyectos = __DIR__ . '/../data/proyectos.json';
$contenidoProyectos = false;
$proyectos = [];
if ($correoCambio) {
    $contenidoProyectos = is_readable($rutaProyectos) ? file_get_contents($rutaProyectos) : false;
    $proyectos = $contenidoProyectos !== false ? json_decode($contenidoProyectos, true) : null;
    if (!is_array($proyectos)) {
        $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible leer los proyectos para actualizar el correo.']);
    }
}

$usuario = $usuarios[$indiceUsuario];
$usuario['name'] = $nombre;
$usuario['email'] = $correoNuevo;
if (isset($datosNuevos['bio'])) {
    $usuario['bio'] = (string) $datosNuevos['bio'];
}
if (isset($datosNuevos['avatar'])) {
    $usuario['avatar'] = (string) $datosNuevos['avatar'];
}
if (isset($datosNuevos['role'])) {
    $usuario['role'] = (string) $datosNuevos['role'];
}
if ($contrasenaNueva !== '') {
    $hashContrasena = password_hash($contrasenaNueva, PASSWORD_DEFAULT);
    if ($hashContrasena === false) {
        $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible proteger la nueva contraseña.']);
    }
    $usuario['password'] = $hashContrasena;
}
$usuarios[$indiceUsuario] = $usuario;

if ($correoCambio) {
    foreach ($proyectos as &$proyecto) {
        if (is_array($proyecto) && strtolower(trim((string) ($proyecto['owner_email'] ?? ''))) === $correoActual) {
            $proyecto['owner_email'] = $correoNuevo;
        }
    }
    unset($proyecto);

    foreach ($usuarios as &$registroUsuario) {
        if (!is_array($registroUsuario) || !is_array($registroUsuario['shared_by'] ?? null)) {
            continue;
        }

        $propietariosActualizados = [];
        foreach ($registroUsuario['shared_by'] as $propietarioCompartido) {
            $correoPropietario = strtolower(trim((string) $propietarioCompartido));
            $correoPropietario = $correoPropietario === $correoActual ? $correoNuevo : $correoPropietario;
            if ($correoPropietario !== '' && !in_array($correoPropietario, $propietariosActualizados, true)) {
                $propietariosActualizados[] = $correoPropietario;
            }
        }
        $registroUsuario['shared_by'] = $propietariosActualizados;
    }
    unset($registroUsuario);
}

$jsonUsuarios = json_encode($usuarios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$jsonProyectos = $correoCambio
    ? json_encode($proyectos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    : null;
if ($jsonUsuarios === false || ($correoCambio && $jsonProyectos === false)) {
    $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible preparar los cambios del perfil.']);
}

$proyectosAnteriores = $contenidoProyectos;
if ($correoCambio) {
    $bytesEscritos = file_put_contents($rutaProyectos, $jsonProyectos, LOCK_EX);
    if ($bytesEscritos !== strlen($jsonProyectos)) {
        if ($proyectosAnteriores !== false
            && file_put_contents($rutaProyectos, $proyectosAnteriores, LOCK_EX) !== strlen($proyectosAnteriores)) {
            $responder(500, ['status' => 'error', 'mensaje' => 'Falló la actualización y no fue posible restaurar el archivo de proyectos.']);
        }
        $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible actualizar el correo de los proyectos.']);
    }
}

if (file_put_contents($rutaUsuarios, $jsonUsuarios, LOCK_EX) !== strlen($jsonUsuarios)) {
    $usuariosRestaurados = $contenidoUsuarios !== false
        && file_put_contents($rutaUsuarios, $contenidoUsuarios, LOCK_EX) === strlen($contenidoUsuarios);
    $proyectosRestaurados = !$correoCambio
        || ($proyectosAnteriores !== false
            && file_put_contents($rutaProyectos, $proyectosAnteriores, LOCK_EX) === strlen($proyectosAnteriores));
    if (!$usuariosRestaurados || !$proyectosRestaurados) {
        $responder(500, ['status' => 'error', 'mensaje' => 'No se pudo guardar el perfil y tampoco restaurar todos los datos anteriores.']);
    }
    $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible guardar los cambios del perfil.']);
}

$_SESSION['email'] = $correoNuevo;
$_SESSION['user'] = [
    'name' => $nombre,
    'email' => $correoNuevo,
    'tipo' => (string) ($usuario['tipo'] ?? ($_SESSION['tipo'] ?? '1')),
];

$responder(200, ['status' => 'ok', 'mensaje' => 'Perfil actualizado correctamente.']);
