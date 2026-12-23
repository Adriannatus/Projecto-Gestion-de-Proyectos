<?php
header('Content-Type: application/json');

$jsonRecibido = file_get_contents('php://input');
$nuevaTarea = json_decode($jsonRecibido, true);

if (!$nuevaTarea) {
    echo json_encode(['status' => 'error', 'mensaje' => 'No se recibieron datos válidos']);
    exit();
}

// Validacion: la fecha limite no puede ser anterior a la fecha de inicio.
$fechaInicio = (string) ($nuevaTarea['ifecha'] ?? '');
$fechaFin = (string) ($nuevaTarea['tfecha'] ?? '');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin) || $fechaFin < $fechaInicio) {
    echo json_encode(['status' => 'error', 'mensaje' => 'La fecha límite no puede ser anterior a la fecha de inicio de la tarea.']);
    exit();
} 

$directorio = __DIR__ . '/../data';
if (!file_exists($directorio)) {
    mkdir($directorio, 0777, true);
}

$rutaProyectos = $directorio . '/proyectos.json';
$rutaTareas = $directorio . '/tareas.json';

// 1. Guardar en tareas.json
$tareas = [];
if (file_exists($rutaTareas)) {
    $tareas = json_decode(file_get_contents($rutaTareas), true) ?? [];
}
$tareas[] = $nuevaTarea;
file_put_contents($rutaTareas, json_encode($tareas, JSON_PRETTY_PRINT));

// 2. Vincular la tarea dentro de proyectos.json
$encontrado = false;
if (file_exists($rutaProyectos)) {
    $proyectos = json_decode(file_get_contents($rutaProyectos), true) ?? [];

    foreach ($proyectos as &$proyecto) {
        // Coincidir nombre del proyecto con el input 'nombrep'
        if (isset($proyecto['titulo']) && strcasecmp(trim($proyecto['titulo']), trim($nuevaTarea['nombrep'])) === 0) {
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
        file_put_contents($rutaProyectos, json_encode($proyectos, JSON_PRETTY_PRINT));
    }
}

echo json_encode([
    'status' => 'ok',
    'mensaje' => $encontrado ? 'Tarea asignada al proyecto con éxito' : 'Tarea guardada en tareas.json (Proyecto no encontrado por nombre)',
    'tarea' => $nuevaTarea
]);
?>