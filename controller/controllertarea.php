<?php
require_once __DIR__ . '/acceso_proyectos.php';

header('Content-Type: application/json');

$responder = static function (int $codigo, array $respuesta): void {
    http_response_code($codigo);
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
};

if (!esLiderSesionProyecto() || correoSesionProyecto() === '') {
    $responder(403, ['status' => 'error', 'mensaje' => 'Inicia sesión como líder para administrar tareas.']);
}

$jsonRecibido = file_get_contents('php://input');
$nuevaTarea = json_decode($jsonRecibido, true);

if (!is_array($nuevaTarea)) {
    $responder(422, ['status' => 'error', 'mensaje' => 'No se recibieron datos válidos.']);
}

// Validacion: la fecha limite no puede ser anterior a la fecha de inicio.
$fechaInicio = (string) ($nuevaTarea['ifecha'] ?? '');
$fechaFin = (string) ($nuevaTarea['tfecha'] ?? '');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin) || $fechaFin < $fechaInicio) {
    $responder(422, ['status' => 'error', 'mensaje' => 'La fecha límite no puede ser anterior a la fecha de inicio de la tarea.']);
} 

$directorio = __DIR__ . '/../data';
if (!file_exists($directorio)) {
    mkdir($directorio, 0777, true);
}

$rutaProyectos = $directorio . '/proyectos.json';
$rutaTareas = $directorio . '/tareas.json';

// Vincular la tarea solo al proyecto propio identificado por su ID.
$encontrado = false;
if (file_exists($rutaProyectos)) {
    $proyectos = json_decode(file_get_contents($rutaProyectos), true);
    if (!is_array($proyectos)) {
        $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible leer los proyectos.']);
    }

    foreach ($proyectos as &$proyecto) {
        // Coincidir nombre del proyecto con el input 'nombrep'
        if (is_array($proyecto)
            && proyectoEditableParaSesion($proyecto)
            && (string) ($proyecto['id'] ?? '') === (string) ($nuevaTarea['project_id'] ?? '')) {
            if (!isset($proyecto['tareas']) || !is_array($proyecto['tareas'])) {
                $proyecto['tareas'] = [];
            }
            $proyecto['tareas'][] = $nuevaTarea;
            $proyecto['totalTareas'] = count($proyecto['tareas']);
            $proyecto['status'] = count(array_filter(
                $proyecto['tareas'],
                static fn ($tarea) => filter_var($tarea['status'] ?? false, FILTER_VALIDATE_BOOLEAN)
            )) === count($proyecto['tareas']);
            $encontrado = true;
            break;
        }
    }

    if ($encontrado) {
        $jsonProyectos = json_encode($proyectos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonProyectos === false || file_put_contents($rutaProyectos, $jsonProyectos, LOCK_EX) === false) {
            $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible guardar la tarea en el proyecto.']);
        }
    }
}

if (!$encontrado) {
    $responder(404, ['status' => 'error', 'mensaje' => 'El proyecto no existe o no pertenece a tu cuenta.']);
}

// Mantener también el registro general de tareas.
$tareas = [];
if (file_exists($rutaTareas)) {
    $contenidoTareas = file_get_contents($rutaTareas);
    $tareas = $contenidoTareas !== false ? json_decode($contenidoTareas, true) : null;
    if (!is_array($tareas)) {
        $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible leer el registro de tareas.']);
    }
}
$tareas[] = $nuevaTarea;
$jsonTareas = json_encode($tareas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($jsonTareas === false || file_put_contents($rutaTareas, $jsonTareas, LOCK_EX) === false) {
    $responder(500, ['status' => 'error', 'mensaje' => 'La tarea se vinculó al proyecto, pero no se pudo actualizar el registro general.']);
}

echo json_encode([
    'status' => 'ok',
    'mensaje' => 'Tarea asignada al proyecto con éxito',
    'tarea' => $nuevaTarea
]);
?>