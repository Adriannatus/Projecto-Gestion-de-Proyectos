<?php
    require_once __DIR__ . '/acceso_proyectos.php';

    header('Content-Type: application/json; charset=utf-8');

    $responder = static function (int $codigo, array $respuesta): void {
        http_response_code($codigo);
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
        exit;
    };

    if (!esLiderSesionProyecto() || correoSesionProyecto() === '') {
        $responder(403, ['status' => 'error', 'mensaje' => 'Inicia sesión como líder para crear proyectos.']);
    }

    $jsonRecibido = file_get_contents('php://input');
    $datos = json_decode($jsonRecibido, true);

    if (!is_array($datos)) {
        $responder(422, ['status' => 'error', 'mensaje' => 'Los datos del proyecto no son válidos.']);
    }

    // Validacion: la fecha de finalizacion no puede ser anterior a la de inicio.
    $fechaInicio = (string) ($datos['fechai'] ?? '');
    $fechaFin = (string) ($datos['fechat'] ?? '');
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
            $proyectosGuardados = $contenido !== false ? json_decode($contenido, true) : null;
            if (!is_array($proyectosGuardados)) {
                $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible leer los proyectos guardados.']);
            }
            $proyectos = $proyectosGuardados;
        }

    $datos['owner_email'] = correoSesionProyecto();
    $proyectos[] = $datos;

    // Guardar en el disco
    $jsonProyectos = json_encode($proyectos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($jsonProyectos === false || file_put_contents($rutaArchivo, $jsonProyectos, LOCK_EX) === false) {
        $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible guardar el proyecto.']);
    }

    //Responder para confirmar en consola
        echo json_encode([
            'status' => 'ok',
            'mensaje' => 'Proyecto guardado correctamente.',
            'proyecto' => $datos
        ]);
?>