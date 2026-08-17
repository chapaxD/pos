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
        echo json_encode(registrarProveedor($payload->proveedor));
        break;

    case 'obtener':
        echo json_encode(obtenerProveedores());
        break;

    case 'obtener_por_id':
        echo json_encode(obtenerProveedorPorId($payload->id));
        break;

    case 'buscar':
        echo json_encode(buscarProveedoresPorNombre($payload->nombre));
        break;

    case 'editar':
        echo json_encode(editarProveedor($payload->proveedor));
        break;

    case 'eliminar':
        echo json_encode(eliminarProveedor($payload->id));
        break;

    case 'compras_por_proveedor':
        echo json_encode(obtenerComprasPorProveedor($payload->id));
        break;

    default:
        echo json_encode(["error" => "Acción no reconocida"]);
        break;
}