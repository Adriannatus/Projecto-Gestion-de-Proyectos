<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
	http_response_code(405);
	exit("Este controlador debe recibir el formulario por POST.");
}

$datos = [
	"nombre" => $_POST["nombre"],
	"ifecha" => $_POST["ifecha"],
	"tfecha" => $_POST["tfecha"],
];

if (in_array("", $datos, true)) {
	http_response_code(400);
	exit("Completa el nombre, la fecha de inicio y la fecha de cierre.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Proyecto recibido - GPE</title>
</head>
<body>
	<h1>Datos del proyecto recibidos</h1>
	<pre id="resultado">Creando el proyecto...</pre>
	<a href="../views/creartarea.php">Volver al formulario</a>

	<script type="module">
		import { proyecto } from "../models/proyecto.js";

		const datos = <?= json_encode($datos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
		const nuevoProyecto = new proyecto(null, datos.nombre, "Proyecto creado desde el formulario", false);
		nuevoProyecto.agregartarea(datos.nombre, datos.ifecha, datos.tfecha);

		document.getElementById("resultado").textContent = JSON.stringify(nuevoProyecto.Resumen(), null, 2);
	</script>
</body>
</html>