<?php

include_once "encabezado.php";
$payload = json_decode(file_get_contents("php://input"));

if (!$payload || !isset($payload->accion)) {
    http_response_code(400);
    echo json_encode(['error' => 'Acción no definida o payload inválido']);
    exit;
}

include_once "funciones.php";

$accion = $payload->accion;

switch ($accion) {
    case 'registrar':
        if (!isset($payload->permiso)) {
            http_response_code(400);
            echo json_encode(['error' => 'Falta el permiso para registrar']);
            exit;
        }
        echo json_encode(registrarPermiso($payload->permiso));
        break;

    case 'obtener':
        echo json_encode(
            [
                "permisos" => obtenerPermisos(),
                "usuarios" => obtenerUsuarios(),
            ]
        );
        break;

    case 'editar':
        if (!isset($payload->permiso)) {
            http_response_code(400);
            echo json_encode(['error' => 'Falta el permiso para editar']);
            exit;
        }
        echo json_encode(editarPermiso($payload->permiso));
        break;

    case 'eliminar':
        if (!isset($payload->id)) {
            http_response_code(400);
            echo json_encode(['error' => 'Falta el ID para eliminar']);
            exit;
        }
        echo json_encode(eliminarPermiso($payload->id));
        break;

    case 'asignarRol':
        if (!isset($payload->usuario_id) || !isset($payload->rol_id)) {
            http_response_code(400);
            echo json_encode(['error' => 'Faltan parámetros (usuario_id o rol_id)']);
            exit;
        }
        $resultado = asignarRol($payload->usuario_id, $payload->rol_id);
        echo json_encode(['exito' => $resultado]);
        break;
// Endpoint para verificar permisos de un usuario
		case 'verificarPermiso':
			if (!isset($payload->usuario_id) || !isset($payload->permiso)) {
				http_response_code(400);
				echo json_encode(['error' => 'Faltan parámetros (usuario_id o permiso)']);
				exit;
			}
			$resultado = verificarPermiso($payload->usuario_id, $payload->permiso);
			echo json_encode(['tiene_permiso' => $resultado]);
			break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Acción no reconocida']);
        break;
}
