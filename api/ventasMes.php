<?php
include_once "encabezado.php";
$payload = json_decode(file_get_contents("php://input"));
if (!$payload) {
    http_response_code(500);
    exit;
}

include_once "funciones.php";

$accion = $payload->accion;

switch ($accion) {
    case 'registrar':
        echo json_encode(registrarProducto($payload->producto));
        break;

    case 'obtener_totales_ventas':
        $anio = $payload->anio;
        echo json_encode(obtenerTotalesVentasPorMes($anio));
        break;

    // Otros casos...
    default:
        echo json_encode("No se reconoce");
        break;
}

?>
