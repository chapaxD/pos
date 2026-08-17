<?php

/**
 * MÓDULO DE AUDITORÍA
 * Registra las acciones importantes realizadas por los usuarios en el sistema.
 */

function registrarLog($accion, $detalles = "") {
    try {
        // Obtenemos los datos del usuario desde la sesión
        $idUsuario = $_SESSION['idUsuario'] ?? null;
        
        $nombreUsuario = 'Sistema/Desconocido';
        if ($idUsuario) {
            // Si no tenemos el nombre en sesión, intentamos buscarlo una sola vez
            if (!isset($_SESSION['usuario_nombre_log'])) {
                $usuarioObj = obtenerUsuarioPorId($idUsuario);
                // Validamos que obtuvimos un objeto antes de acceder a sus propiedades
                if ($usuarioObj && is_object($usuarioObj)) {
                    $_SESSION['usuario_nombre_log'] = $usuarioObj->usuario;
                } else {
                    $_SESSION['usuario_nombre_log'] = 'ID: ' . $idUsuario;
                }
            }
            $nombreUsuario = $_SESSION['usuario_nombre_log'];
        }

        $sentencia = "INSERT INTO logs (id_usuario, usuario, accion, detalles) VALUES (?, ?, ?, ?)";
        $parametros = [$idUsuario, $nombreUsuario, $accion, $detalles];
        
        // Usamos ejecutarSentencia o similar, pero insertar está bien si aseguramos parámetros
        return insertar($sentencia, $parametros);
    } catch (\Throwable $e) {
        // Usamos Throwable para capturar Error y Exception en PHP 7/8
        error_log("Error crítico en auditoría: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtiene los logs más recientes para la vista de administración
 */
function obtenerLogsRecientes($limite = 50) {
    $sentencia = "SELECT * FROM logs ORDER BY fecha DESC LIMIT ?";
    return selectPrepare($sentencia, [$limite]);
}
