<?php
// api/obtener_ventas_productos.php

include_once "encabezado.php";  // Archivo de configuración y conexión
include_once "funciones.php";   // Archivo que contiene las funciones

// Decodificar el payload JSON
$payload = json_decode(file_get_contents("php://input"));

// Verificar que la acción sea 'obtener_ventas'
if (isset($payload->accion) && $payload->accion === 'obtener_ventas') {
    try {
        // Serie mensual de importes vendidos para el pronóstico.
        $ventas = obtenerTotalesVentasMensualesParaAnalisis();

        // Devolver los resultados como JSON
        echo json_encode($ventas);
    } catch (Exception $e) {
        // Manejar posibles errores
        http_response_code(500);
        echo json_encode(["error" => "Error al obtener las ventas: " . $e->getMessage()]);
    }
} else {
    // Si la acción no es válida, devolver un error
    http_response_code(400);
    echo json_encode(["error" => "Acción no reconocida"]);
}
