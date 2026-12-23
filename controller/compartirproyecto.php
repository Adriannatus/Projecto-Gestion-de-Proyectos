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

if (!esLiderSesionProyecto() || correoSesionProyecto() === '') {
    $responder(403, ['status' => 'error', 'mensaje' => 'Solo un líder con sesión iniciada puede compartir proyectos.']);
}

$datos = json_decode(file_get_contents('php://input'), true);
$correoInvitado = strtolower(trim((string) (is_array($datos) ? ($datos['email'] ?? '') : '')));
$tokenSesion = (string) ($_SESSION['csrf_compartir'] ?? '');
$tokenRecibido = (string) (is_array($datos) ? ($datos['csrf_token'] ?? '') : '');

if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
    $responder(403, ['status' => 'error', 'mensaje' => 'La solicitud expiró. Recarga la página e inténtalo de nuevo.']);
}

if (!filter_var($correoInvitado, FILTER_VALIDATE_EMAIL)) {
    $responder(422, ['status' => 'error', 'mensaje' => 'Ingresa un correo electrónico válido.']);
}

if ($correoInvitado === correoSesionProyecto()) {
    $responder(422, ['status' => 'error', 'mensaje' => 'No puedes agregarte como colaborador.']);
}

$rutaUsuarios = __DIR__ . '/../data/usuarios.json';
$contenidoUsuarios = is_readable($rutaUsuarios) ? file_get_contents($rutaUsuarios) : false;
$usuarios = $contenidoUsuarios !== false ? json_decode($contenidoUsuarios, true) : null;

if (!is_array($usuarios)) {
    $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible leer los usuarios registrados.']);
}

$indiceInvitado = null;
foreach ($usuarios as $indice => $usuario) {
    if (is_array($usuario) && strtolower(trim((string) ($usuario['email'] ?? ''))) === $correoInvitado) {
        $indiceInvitado = $indice;
        break;
    }
}

if ($indiceInvitado === null) {
    $responder(404, ['status' => 'error', 'mensaje' => 'No existe una cuenta registrada con ese correo.']);
}

$propietariosCompartidos = is_array($usuarios[$indiceInvitado]['shared_by'] ?? null)
    ? $usuarios[$indiceInvitado]['shared_by']
    : [];
$yaCompartido = false;
foreach ($propietariosCompartidos as $propietarioCompartido) {
    if (strtolower(trim((string) $propietarioCompartido)) === correoSesionProyecto()) {
        $yaCompartido = true;
        break;
    }
}

if (!$yaCompartido) {
    $propietariosCompartidos[] = correoSesionProyecto();
    $usuarios[$indiceInvitado]['shared_by'] = array_values($propietariosCompartidos);
    $jsonUsuarios = json_encode($usuarios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($jsonUsuarios === false || file_put_contents($rutaUsuarios, $jsonUsuarios, LOCK_EX) === false) {
        $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible guardar el acceso compartido.']);
    }
}

$responder(200, [
    'status' => 'ok',
    'mensaje' => $yaCompartido ? 'Ese usuario ya tiene acceso a tus proyectos.' : 'Acceso concedido a los proyectos.',
]);
