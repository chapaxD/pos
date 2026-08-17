<?php

function obtenerVentasPorCliente() {
    $sentencia = "SELECT c.nombre, SUM(v.total) AS \"totalVentas\" FROM ventas v
	INNER JOIN clientes c ON c.id = v.idcliente
	GROUP BY c.id, c.nombre";
    return selectQuery($sentencia);
}

function obtenerClientesPorNombre($nombre) {
    $sentencia = "SELECT * FROM clientes WHERE nombre LIKE ?";
    $parametros = ["%" . $nombre . "%"];
    return selectPrepare($sentencia, $parametros);
}

function obtenerClientes() {
    $sentencia = "SELECT * FROM clientes";
    return selectQuery($sentencia);
}

function registrarCliente($cliente) {
    $sentencia = "INSERT INTO clientes (nombre, telefono) VALUES (?,?)";
    $parametros = [$cliente->nombre, $cliente->telefono];
    return insertar($sentencia, $parametros);
}

function obtenerClientePorId($id) {
    $sentencia = "SELECT * FROM clientes WHERE id = ?";
    return selectRegresandoObjeto($sentencia, [$id]);
}

function editarCliente($cliente) {
    $sentencia = "UPDATE clientes SET nombre = ?, telefono = ? WHERE id = ?";
    $parametros = [$cliente->nombre, $cliente->telefono, $cliente->id];
    return editar($sentencia, $parametros);
}

function eliminarCliente($id) {
    $sentencia = "DELETE FROM clientes WHERE id = ?";
    return eliminar($sentencia, $id);
}
