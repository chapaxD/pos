<?php
include_once "encabezado.php"; // Configuración de conexión
include_once "funciones.php"; // Archivo con las funciones

// Decodificar el payload JSON
$payload = json_decode(file_get_contents("php://input"));

// Verificar que la acción sea 'obtener_datos_producto'
if (isset($payload->accion) && $payload->accion === 'obtener_datos_producto') {
    try {
        // Llamar a la función para obtener los datos del producto
        $productos = obtenerDatosProducto();

        // Devolver los resultados como JSON
        echo json_encode($productos);
    } catch (Exception $e) {
        // Manejar posibles errores
        http_response_code(500);
        echo json_encode(["error" => "Error al obtener los datos: " . $e->getMessage()]);
    }
} else {
    // Si la acción no es válida, devolver un error
    http_response_code(400);
    echo json_encode(["error" => "Acción no reconocida"]);
}
