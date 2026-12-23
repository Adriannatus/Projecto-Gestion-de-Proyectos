<?php
    header('Content-Type: application/json');

    // Recibe los datos de JS tal cual vienen
    $jsonRecibido = file_get_contents('php://input');
    $datos = json_decode($jsonRecibido, true);

    // Validacion: la fecha de finalizacion no puede ser anterior a la de inicio.
    $fechaInicio = is_array($datos) ? (string) ($datos['fechai'] ?? '') : '';
    $fechaFin = is_array($datos) ? (string) ($datos['fechat'] ?? '') : '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin) || $fechaFin < $fechaInicio) {
        http_response_code(422);
        echo json_encode([
            'status' => 'error',
            'mensaje' => 'La fecha de finalización no puede ser anterior a la fecha de inicio del proyecto.'
        ]);
        exit();
    }

    // Apunta a la carpeta /data (saliendo de /controllers)
    $directorio = __DIR__ . '/../data';

        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }

    $rutaArchivo = $directorio . '/proyectos.json';

    // Leer lo que haya y adjuntar el nuevo registro
    $proyectos = [];
        if (file_exists($rutaArchivo)) {
            $contenido = file_get_contents($rutaArchivo);
            $proyectos = json_decode($contenido, true) ?? [];
        }

    $proyectos[] = $datos;

    // Guardar en el disco
    file_put_contents($rutaArchivo, json_encode($proyectos, JSON_PRETTY_PRINT));

    //Responder para confirmar en consola
        echo json_encode([
            'status' => 'ok',
            'mensaje' => 'Dato recibido y guardado en /data sin validaciones',
            'usuario' => $datos
        ]);
?>