<?php
    header('Content-Type: application/json');

    // Recibe los datos de JS tal cual vienen
    $jsonRecibido = file_get_contents('php://input');
    $datos = json_decode($jsonRecibido, true);

    // Apunta a la carpeta /data (saliendo de /controllers)
    $directorio = __DIR__ . '/../data';

        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }

    $rutaArchivo = $directorio . '/usuarios.json';

    // Leer lo que haya y adjuntar el nuevo registro
    $usuarios = [];
        if (file_exists($rutaArchivo)) {
            $contenido = file_get_contents($rutaArchivo);
            $usuarios = json_decode($contenido, true) ?? [];
        }

    $usuarios[] = $datos;

    // Guardar en el disco
    file_put_contents($rutaArchivo, json_encode($usuarios, JSON_PRETTY_PRINT));

    //Responder para confirmar en consola
        echo json_encode([
            'status' => 'ok',
            'mensaje' => 'Dato recibido y guardado en /data sin validaciones',
            'usuario' => $datos
        ]);
?>