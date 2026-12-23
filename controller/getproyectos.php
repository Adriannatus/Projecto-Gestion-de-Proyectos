<?php
require_once __DIR__ . '/acceso_proyectos.php';

header('Content-Type: application/json');

$rutaProyectos = __DIR__ . '/../data/proyectos.json';

if (file_exists($rutaProyectos)) {
    $contenido = file_get_contents($rutaProyectos);
    $proyectos = json_decode($contenido, true);
    echo json_encode(is_array($proyectos) ? filtrarProyectosEditables($proyectos) : []);
} else {
    echo json_encode([]);
}
?>