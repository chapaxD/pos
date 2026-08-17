<?php

// --- MARCAS ---
function obtenerTotalesMarca() {
    $sentencia = "SELECT marcas.nombreMarca AS \"nombreMarca\", SUM(productos_vendidos.precio * productos_vendidos.cantidad) AS \"totalVentas\"
	FROM productos_vendidos
	INNER JOIN productos ON productos.id = productos_vendidos.idproducto
	INNER JOIN marcas ON marcas.id = productos.marca
	WHERE productos_vendidos.tipo = 'venta'
	GROUP BY marcas.id, marcas.nombreMarca";
    return selectQuery($sentencia);
}

function registrarMarca($marca) {
    if (verificarSiMarcaEstaRegistrada($marca->nombreMarca) === 'true') return 'existe';
    $sentencia = "INSERT INTO marcas (nombremarca) VALUES(?)";
    $parametros = [strtoupper($marca->nombreMarca)];
    return insertar($sentencia, $parametros);
}

function obtenerMarcas() {
    $sentencia = "SELECT id, nombremarca AS \"nombreMarca\" FROM marcas";
    return selectQuery($sentencia);
}

function editarMarca($marca) {
    $sentencia = "UPDATE marcas SET nombremarca = ? WHERE id = ?";
    $parametros = [strtoupper($marca->nombreMarca), $marca->id];
    return editar($sentencia, $parametros);
}

function eliminarMarca($id) {
    $sentencia = "DELETE FROM marcas WHERE id = ?";
    return eliminar($sentencia, $id);
}

function verificarSiMarcaEstaRegistrada($nombreMarca) {
    $sentencia = "SELECT CASE WHEN EXISTS(SELECT nombremarca FROM marcas WHERE nombremarca = ?) THEN 'true' ELSE 'false' END AS resultado";
    return selectRegresandoObjeto($sentencia, [strtoupper($nombreMarca)])->resultado;
}

// --- CATEGORÍAS ---
function obtenerTotalesCategoria() {
    $sentencia = "SELECT categorias.nombreCategoria AS \"nombreCategoria\", SUM(productos_vendidos.precio * productos_vendidos.cantidad) AS \"totalVentas\"
	FROM productos_vendidos
	INNER JOIN productos ON productos.id = productos_vendidos.idproducto
	INNER JOIN categorias ON categorias.id = productos.categoria
	WHERE productos_vendidos.tipo = 'venta'
	GROUP BY categorias.id, categorias.nombreCategoria";
    return selectQuery($sentencia);
}

function registrarCategoria($categoria) {
    if (verificarSiCategoriaEstaRegistrada($categoria->nombreCategoria) === 'true') return 'existe';
    $sentencia = "INSERT INTO categorias (nombrecategoria) VALUES(?)";
    $parametros = [strtoupper($categoria->nombreCategoria)];
    return insertar($sentencia, $parametros);
}

function obtenerCategorias() {
    $sentencia = "SELECT id, nombrecategoria AS \"nombreCategoria\" FROM categorias";
    return selectQuery($sentencia);
}

function editarCategoria($categoria) {
    $sentencia = "UPDATE categorias SET nombrecategoria = ? WHERE id = ?";
    $parametros = [strtoupper($categoria->nombreCategoria), $categoria->id];
    return editar($sentencia, $parametros);
}

function eliminarCategoria($id) {
    $sentencia = "DELETE FROM categorias WHERE id = ?";
    return eliminar($sentencia, $id);
}

function verificarSiCategoriaEstaRegistrada($nombreCategoria) {
    $sentencia = "SELECT CASE WHEN EXISTS(SELECT nombrecategoria FROM categorias WHERE nombrecategoria = ?) THEN 'true' ELSE 'false' END AS resultado";
    return selectRegresandoObjeto($sentencia, [strtoupper($nombreCategoria)])->resultado;
}

// --- ROLES ---
function registrarRol($rol) {
    if (verificarSiRolEstaRegistrado($rol->nombre) === 'true') return 'existe';
    $sentencia = "INSERT INTO roles (nombre, descripcion) VALUES(?, ?)";
    $parametros = [strtoupper($rol->nombre), $rol->descripcion];
    return insertar($sentencia, $parametros);
}

function obtenerRoles() {
    $sentencia = "SELECT id, nombre FROM roles";
    return selectQuery($sentencia);
}

function editarRol($rol) {
    $sentencia = "UPDATE roles SET nombre = ?, descripcion = ? WHERE id = ?";
    $parametros = [strtoupper($rol->nombre), $rol->descripcion, $rol->id];
    return editar($sentencia, $parametros);
}

function eliminarRol($id) {
    $sentencia = "DELETE FROM roles WHERE id = ?";
    return eliminar($sentencia, $id);
}

function verificarSiRolEstaRegistrado($nombreRol) {
    $sentencia = "SELECT CASE WHEN EXISTS(SELECT nombre FROM roles WHERE nombre = ?) THEN 'true' ELSE 'false' END AS resultado";
    return selectRegresandoObjeto($sentencia, [strtoupper($nombreRol)])->resultado;
}

function asignarRol($usuario_id, $rol_id) {
    $sentencia = "UPDATE usuarios SET rol_id = ? WHERE id = ?";
    return ejecutarSentencia($sentencia, [$rol_id, $usuario_id]);
}

// --- PERMISOS ---
function verificarPermiso($usuario_id, $permiso) {
    $sentencia = "
        SELECT COUNT(*) as tiene_permiso
        FROM usuarios
        INNER JOIN roles ON usuarios.rol_id = roles.id
        INNER JOIN roles_permisos ON roles.id = roles_permisos.rol_id
        INNER JOIN permisos ON roles_permisos.permiso_id = permisos.id
        WHERE usuarios.id = ? AND permisos.nombre = ?
    ";
    $resultado = selectRegresandoObjeto($sentencia, [$usuario_id, $permiso]);
    return $resultado->tiene_permiso > 0;
}

function registrarPermiso($permiso) {
    if (verificarSiPermisoEstaRegistrado($permiso->nombre) === 'true') return 'existe';
    $sentencia = "INSERT INTO permisos (nombre, descripcion) VALUES(?, ?)";
    $parametros = [strtoupper($permiso->nombre), $permiso->descripcion];
    return insertar($sentencia, $parametros);
}

function obtenerPermisos() {
    $sentencia = "SELECT * FROM permisos";
    return selectQuery($sentencia);
}

function editarPermiso($permiso) {
    $sentencia = "UPDATE permisos SET nombre = ?, descripcion = ? WHERE id = ?";
    $parametros = [strtoupper($permiso->nombre), $permiso->descripcion, $permiso->id];
    return editar($sentencia, $parametros);
}

function eliminarPermiso($id) {
    $sentencia = "DELETE FROM permisos WHERE id = ?";
    return eliminar($sentencia, $id);
}

function verificarSiPermisoEstaRegistrado($nombrePermiso) {
    $sentencia = "SELECT CASE WHEN EXISTS(SELECT nombre FROM permisos WHERE nombre = ?) THEN 'true' ELSE 'false' END AS resultado";
    return selectRegresandoObjeto($sentencia, [strtoupper($nombrePermiso)])->resultado;
}

function asignarPermisoARol($rolId, $permisoId) {
    if (verificarSiRolTienePermiso($rolId, $permisoId) === 'true') return 'existe';
    $sentencia = "INSERT INTO roles_permisos (rol_id, permiso_id) VALUES(?, ?)";
    $parametros = [$rolId, $permisoId];
    return insertar($sentencia, $parametros);
}

function obtenerPermisosPorRol($rolId) {
    $sentencia = "SELECT p.* FROM permisos p
                  INNER JOIN roles_permisos rp ON p.id = rp.permiso_id
                  WHERE rp.rol_id = ?";
    return selectQuery($sentencia, [$rolId]);
}

function obtenerRolesPorPermiso($permisoId) {
    $sentencia = "SELECT r.* FROM roles r
                  INNER JOIN roles_permisos rp ON r.id = rp.rol_id
                  WHERE rp.permiso_id = ?";
    return selectQuery($sentencia, [$permisoId]);
}

function eliminarPermisoDeRol($rolId, $permisoId) {
    $sentencia = "DELETE FROM roles_permisos WHERE rol_id = ? AND permiso_id = ?";
    return eliminar($sentencia, [$rolId, $permisoId]);
}

function verificarSiRolTienePermiso($rolId, $permisoId) {
    $sentencia = "SELECT CASE WHEN EXISTS(SELECT 1 FROM roles_permisos WHERE rol_id = ? AND permiso_id = ?) THEN 'true' ELSE 'false' END AS resultado";
    return selectRegresandoObjeto($sentencia, [$rolId, $permisoId])->resultado;
}
