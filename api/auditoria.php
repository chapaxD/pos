<?php

include_once "encabezado.php";
$payload = json_decode(file_get_contents("php://input"));
if (!$payload) {
    http_response_code(500);
    exit;
}

include_once "funciones.php";

// Verificamos permisos antes de ejecutar cualquier acción (1 es el ID de admin)
verificarRol([1, 'admin']);

$accion = $payload->accion;

switch ($accion) {
    case 'obtener':
        $limite = $payload->limite ?? 50;
        echo json_encode(obtenerLogsRecientes($limite));
        break;

    default:
        echo json_encode("Acción no reconocida en auditoría");
        break;
}
