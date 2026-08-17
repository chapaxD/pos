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
    case 'abrir':
        echo json_encode(abrirCaja($payload->caja));
        break;

    case 'gasto':
        echo json_encode(registrarGastoCaja($payload->gasto));
        break;

    case 'movimiento':
        echo json_encode(registrarMovimientoManualCaja($payload->movimiento));
        break;

    case 'cerrar':
        echo json_encode(cerrarCaja($payload->caja));
        break;

    case 'resumen':
        echo json_encode(obtenerResumenCaja($payload->usuarioId));
        break;

    case 'historial':
        echo json_encode(obtenerHistorialCajas());
        break;

    default:
        echo json_encode(["mensaje" => "Acción no reconocida"]);
        break;
}
