<?php
include_once "encabezado.php"; // Configuración de conexión
include_once "funciones.php"; // Archivo con las funciones

// Decodificar el payload JSON que llega por POST
$payload = json_decode(file_get_contents("php://input"));

// Verificar si la acción está definida y si es válida
if (isset($payload->accion) && $payload->accion === 'obtener_datos_ventas_analizados') {
    try {
        // Llamar a la función para obtener y procesar los datos de ventas analizados
        $ventasAnalizadas = obtenerDatosVentasAnalizados();

        // Si se obtienen resultados, devolverlos como JSON
        if (!empty($ventasAnalizadas)) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'data' => $ventasAnalizadas
            ]);
        } else {
            // Si no se encuentran ventas, devolver un mensaje adecuado
            http_response_code(404);
            echo json_encode([
                'status' => 'error',
                'message' => 'No se encontraron datos de ventas analizados.'
            ]);
        }
    } catch (Exception $e) {
        // Si ocurre algún error, devolver un error 500 con el mensaje de excepción
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Error al obtener los datos de ventas: ' . $e->getMessage()
        ]);
    }
} else {
    // Si la acción no es válida, devolver un error 400
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Acción no reconocida o falta la acción en el payload.'
    ]);
}
?>
