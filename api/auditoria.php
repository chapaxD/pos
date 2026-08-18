<?php

include_once "encabezado.php";

// Manejar peticiones preflight CORS (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$payload = json_decode(file_get_contents("php://input"));
if (!$payload) {
    http_response_code(400);
    echo json_encode(["error" => "No se recibieron datos válidos."]);
    exit;
}

include_once "funciones.php";

// Verificamos permisos antes de ejecutar cualquier acción (1 es el ID de admin)
verificarRol([1, 'admin']);

$accion = $payload->accion;

switch ($accion) {
    case 'obtener':
        $limite = $payload->limite ?? 50;
        try {
            $logs = obtenerLogsRecientes($limite);
            echo json_encode($logs);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(["error" => "Error al consultar los logs: " . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode("Acción no reconocida en auditoría");
        break;
}
