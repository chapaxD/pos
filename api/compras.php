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
        echo json_encode(registrarCompra($payload->compra));
        break;

    case 'obtener':
        echo json_encode(obtenerCompras());
        break;

    case 'obtener_por_filtros':
        echo json_encode([
            'compras' => obtenerComprasPorFiltros($payload->filtros),
            'totalGastado' => obtenerTotalGastadoCompras($payload->filtros)
        ]);
        break;

    case 'obtener_por_id':
        echo json_encode(obtenerCompraPorId($payload->id));
        break;

    case 'eliminar':
        echo json_encode(eliminarCompra($payload->id));
        break;

    default:
        echo json_encode(["error" => "Acción no reconocida"]);
        break;
}