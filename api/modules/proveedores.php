<?php

/**
 * MÓDULO DE PROVEEDORES
 * Gestión completa de proveedores
 */

function obtenerProveedores() {
    $sentencia = "SELECT id, nombre, contacto, telefono, email, direccion, 
                  TO_CHAR(fecha_registro, 'YYYY-MM-DD') AS fecha_registro
                  FROM proveedores ORDER BY nombre ASC";
    return selectQuery($sentencia);
}

function obtenerProveedorPorId($id) {
    $sentencia = "SELECT id, nombre, contacto, telefono, email, direccion, 
                  TO_CHAR(fecha_registro, 'YYYY-MM-DD') AS fecha_registro
                  FROM proveedores WHERE id = ?";
    return selectRegresandoObjeto($sentencia, [$id]);
}

function buscarProveedoresPorNombre($nombre) {
    $sentencia = "SELECT id, nombre, contacto, telefono, email, direccion 
                  FROM proveedores WHERE nombre ILIKE ? OR contacto ILIKE ? OR telefono ILIKE ?
                  LIMIT 10";
    $parametros = ['%' . $nombre . '%', '%' . $nombre . '%', '%' . $nombre . '%'];
    return selectPrepare($sentencia, $parametros);
}

function registrarProveedor($proveedor) {
    $sentencia = "INSERT INTO proveedores (nombre, contacto, telefono, email, direccion, fecha_registro) 
                  VALUES (?, ?, ?, ?, ?, NOW())";
    $parametros = [
        $proveedor->nombre,
        $proveedor->contacto ?? '',
        $proveedor->telefono ?? '',
        $proveedor->email ?? '',
        $proveedor->direccion ?? ''
    ];
    $id = insertar($sentencia, $parametros);
    if ($id) {
        registrarLog("NUEVO PROVEEDOR", "Se registró el proveedor: " . $proveedor->nombre);
    }
    return $id;
}

function editarProveedor($proveedor) {
    $sentencia = "UPDATE proveedores SET nombre = ?, contacto = ?, telefono = ?, email = ?, direccion = ? WHERE id = ?";
    $parametros = [
        $proveedor->nombre,
        $proveedor->contacto ?? '',
        $proveedor->telefono ?? '',
        $proveedor->email ?? '',
        $proveedor->direccion ?? '',
        $proveedor->id
    ];
    $resultado = editar($sentencia, $parametros);
    if ($resultado) {
        registrarLog("EDITAR PROVEEDOR", "Se actualizó el proveedor: " . $proveedor->nombre);
    }
    return $resultado;
}

function eliminarProveedor($id) {
    $proveedor = obtenerProveedorPorId($id);
    $sentencia = "DELETE FROM proveedores WHERE id = ?";
    $resultado = eliminar($sentencia, [$id]);
    if ($resultado) {
        registrarLog("ELIMINAR PROVEEDOR", "Se eliminó el proveedor: " . ($proveedor->nombre ?? "ID $id"));
    }
    return $resultado;
}