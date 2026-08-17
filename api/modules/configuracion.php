<?php

define("FECHA_HOY", date("Y-m-d"));
define('DIRECTORIO', './logos/');
define("PASSWORD_DEFECTO", "RogerAndia");

function codificar($imagen) {
    // Si la imagen viene con el prefijo Base64, lo removemos dinámicamente
    if (strpos($imagen, ',') !== false) {
        $imagen = explode(',', $imagen)[1];
    }
    
    $imagen = str_replace(' ', '+', $imagen);
    $data = base64_decode($imagen);
    
    if (!file_exists(DIRECTORIO)) {
        mkdir(DIRECTORIO, 0777, true);
    }

    $file = DIRECTORIO . 'logo.png';
    file_put_contents($file, $data);
    return $file;
}

function obtenerAjustes() {
    $sentencia = "SELECT * FROM configuracion";
    return selectRegresandoObjeto($sentencia);
}

function registrarAjustes($ajustes) {
    $logo = ($ajustes->cambiaLogo) ? codificar($ajustes->logo) : $ajustes->logo;
    $sentencia = (!obtenerAjustes()) ?
        "INSERT INTO configuracion (nombre, telefono, logo) VALUES (?,?,?)" :
        "UPDATE configuracion SET nombre = ?, telefono = ?, logo = ?";

    $parametros = [$ajustes->nombre, $ajustes->telefono, $logo];
    return (!obtenerAjustes()) ? insertar($sentencia, $parametros) : editar($sentencia, $parametros);
}
