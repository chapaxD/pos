<?php

function iniciarSesion($usuario) {
    $sentencia = "
        SELECT 
            u.id, 
            u.usuario, 
            u.nombre, 
            u.password, 
            u.rol_id, 
            r.nombre AS rol
        FROM usuarios u
        INNER JOIN roles r ON u.rol_id = r.id
        WHERE u.usuario = ?";
    $parametros = [$usuario->usuario];
    $resultado = selectRegresandoObjeto($sentencia, $parametros);

    if ($resultado) {
        $loginCorrecto = verificarPassword($resultado->id, $usuario->password);
        if ($loginCorrecto) {
             // Almacenar el ID del usuario y su rol en la sesión
             $_SESSION['idUsuario'] = $resultado->id; 
             $_SESSION['rol_id'] = $resultado->rol_id;
             $_SESSION['rol_nombre'] = strtoupper($resultado->rol);
 
             registrarLog("INICIO SESIÓN", "El usuario ha ingresado al sistema.");

            $datos = [
                "id" => $resultado->id,
                "usuario" => $resultado->usuario,
                "nombre" => $resultado->nombre,
                "rol" => $resultado->rol
            ];    

            return ["estado" => $loginCorrecto, "usuario" => $datos];
        } else {
            registrarLog("INTENTO FALLIDO", "Intento de inicio de sesión fallido para el usuario: " . $usuario->usuario);
        }
    } else {
        registrarLog("USUARIO NO ENCONTRADO", "Intento de inicio de sesión con usuario inexistente: " . $usuario->usuario);
    }
    return ["estado" => false, "mensaje" => "Usuario o contraseña incorrectos"];
}

function verificarPassword($idUsuario, $password) {
    $sentencia = "SELECT password FROM usuarios WHERE id = ?";
    $parametros = [$idUsuario];
    $resultado = selectRegresandoObjeto($sentencia, $parametros);
    if (!$resultado) return false;
    return password_verify($password, $resultado->password);
}

function cambiarPassword($idUsuario, $password) {
    $sentencia = "UPDATE usuarios SET password = ? WHERE id = ?";
    $parametros = [$password, $idUsuario];
    return editar($sentencia, $parametros);
}

function registrarUsuario($usuario) {
    $sentencia = "INSERT INTO usuarios (usuario, nombre, telefono, password, rol_id) VALUES (?,?,?,?,?)";
    $parametros = [$usuario->usuario, $usuario->nombre, $usuario->telefono, $usuario->password, $usuario->rol_id];
    return insertar($sentencia, $parametros);
}

function obtenerUsuarioPorId($id) {
    $sentencia = "SELECT id, usuario, nombre, telefono, rol_id FROM usuarios WHERE id = ?";
    return selectRegresandoObjeto($sentencia, [$id]);
}

function editarUsuario($usuario) {
    $sentencia = "UPDATE usuarios SET usuario = ?, nombre = ?, telefono = ?, rol_id = ? WHERE id = ?";
    $parametros = [$usuario->usuario, $usuario->nombre, $usuario->telefono, $usuario->rol_id, $usuario->id];
    return editar($sentencia, $parametros);
}

function eliminarUsuario($id) {
    $usuario = obtenerUsuarioPorId($id);
    $resultado = eliminar("DELETE FROM usuarios WHERE id = ?", [$id]);
    if ($resultado) {
        registrarLog("ELIMINAR USUARIO", "Se eliminó al usuario: " . ($usuario->usuario ?? "ID $id"));
    }
    return $resultado;
}

function obtenerUsuarios() {
    $sentencia = "
        SELECT usuarios.*, roles.nombre AS nombre_rol
        FROM usuarios
        LEFT JOIN roles ON usuarios.rol_id = roles.id
    ";
    return selectQuery($sentencia);
}

function verificarRol($rolesPermitidos) {
    $rolesPermitidos = (array)$rolesPermitidos;
    // Normalizamos a mayúsculas para comparar nombres si es necesario
    $rolesPermitidosUpper = array_map('strtoupper', $rolesPermitidos);
    
    $idRolSesion = $_SESSION['rol_id'] ?? null;
    $nombreRolSesion = isset($_SESSION['rol_nombre']) ? strtoupper($_SESSION['rol_nombre']) : null;

    if (!$idRolSesion || (!in_array($idRolSesion, $rolesPermitidos) && !in_array($nombreRolSesion, $rolesPermitidosUpper))) {
        http_response_code(403); // Acceso denegado
        echo json_encode(['error' => 'No tienes permiso para realizar esta acción.']);
        exit();
    }
}
