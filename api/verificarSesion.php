<?php
session_start();
error_log("Datos de la sesión: " . print_r($_SESSION, true));
if (isset($_SESSION['user_id']) && isset($_SESSION['rol'])) {
    echo json_encode([
        "estado" => true,
        "user_id" => $_SESSION['user_id'],
        "rol" => $_SESSION['rol']
    ]);
} else {
    echo json_encode([
        "estado" => false,
        "error" => "Sesión no activa"
    ]);
}

