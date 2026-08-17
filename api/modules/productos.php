<?php

function obtenerDatosProducto() {
    $sentencia = "
        SELECT 
            p.id AS id_producto,
            p.nombre AS nombre_producto,
            p.precioventa AS precio_venta,
            p.preciocompra AS precio_compra,
            p.existencia AS existencia,
            m.nombremarca AS marca,
            c.nombrecategoria AS categoria,
            (SELECT AVG(precio) 
             FROM productos_vendidos pv 
             WHERE pv.idproducto = p.id AND pv.tipo = 'venta') AS precio_promedio_venta,
            (SELECT AVG(precio) 
             FROM productos_vendidos pv 
             WHERE pv.idproducto = p.id AND pv.tipo = 'cuenta') AS precio_promedio_compra
        FROM productos p
        LEFT JOIN marcas m ON p.marca = m.id
        LEFT JOIN categorias c ON p.categoria = c.id
    ";
    return selectQuery($sentencia);
}

function restarExistenciaProducto($cantidad, $id) {
    $producto = obtenerProductoPorId($id);
    $sentencia = "UPDATE productos SET existencia =  existencia - ? WHERE id = ?";
    $parametros = [$cantidad, $id];
    $resultado = editar($sentencia, $parametros);
    if ($resultado) {
        registrarLog("RESTAR STOCK", "Se quitaron $cantidad unidades al producto: " . ($producto->nombre ?? "ID $id"));
    }
    return $resultado;
}

function agregarExistenciaProducto($cantidad, $id) {
    $producto = obtenerProductoPorId($id);
    $sentencia = "UPDATE productos SET existencia =  existencia + ? WHERE id = ?";
    $parametros = [$cantidad, $id];
    $resultado = editar($sentencia, $parametros);
    if ($resultado) {
        registrarLog("AGREGAR STOCK", "Se agregaron $cantidad unidades al producto: " . ($producto->nombre ?? "ID $id"));
    }
    return $resultado;
}

function calcularGananciaInventario() {
    $sentencia = "SELECT SUM((precioventa * existencia)-(preciocompra * existencia)) AS \"gananciaInventario\" FROM productos";
    return selectRegresandoObjeto($sentencia)->gananciaInventario;
}

function calcularTotalInventario() {
    $sentencia = "SELECT SUM(precioventa * existencia) AS \"totalInventario\" FROM productos";
    return selectRegresandoObjeto($sentencia)->totalInventario;
}

function calcularNumeroTotalProductos() {
    $sentencia = "SELECT SUM(existencia) AS \"numeroProductos\" FROM productos";
    return selectRegresandoObjeto($sentencia)->numeroProductos;
}

function buscarProductoPorNombreOCodigo($producto) {
    $sentencia = "SELECT 
    id, codigo, nombre, preciocompra AS \"precioCompra\", precioventa AS \"precioVenta\", existencia, 
    vendidomayoreo AS \"vendidoMayoreo\", preciomayoreo AS \"precioMayoreo\", cantidadmayoreo AS \"cantidadMayoreo\", 
    marca, categoria, fecha_entrada 
    FROM productos WHERE (codigo = ? OR nombre LIKE ? OR codigo LIKE ?) LIMIT 10";
    $parametros = [$producto, '%' . $producto . '%', '%' . $producto . '%'];
    return selectPrepare($sentencia, $parametros);
}

function registrarProducto($producto) {
    $sentencia = "INSERT INTO productos (codigo, nombre, preciocompra, precioventa, existencia, vendidomayoreo, preciomayoreo, cantidadmayoreo, marca, categoria, fecha_entrada) VALUES(?,?,?,?,?,?,?,?,?,?,?)";
    $parametros = [
        $producto->codigo, 
        $producto->nombre, 
        (float)$producto->precioCompra, 
        (float)$producto->precioVenta, 
        (float)$producto->existencia, 
        (int)$producto->vendidoMayoreo, 
        (float)$producto->precioMayoreo, 
        (float)$producto->cantidadMayoreo, 
        (int)$producto->marca, 
        (int)$producto->categoria, 
        $producto->fecha_entrada
    ];
    $id = insertar($sentencia, $parametros);
    if ($id) {
        registrarLog("NUEVO PRODUCTO", "Se registró el producto: " . $producto->nombre . " con stock: " . $producto->existencia);
    }
    return $id;
}

function obtenerProductos() {
    $sentencia = "SELECT 
    p.id, p.codigo, p.nombre, p.preciocompra AS \"precioCompra\", p.precioventa AS \"precioVenta\", p.existencia, 
    p.vendidomayoreo AS \"vendidoMayoreo\", p.preciomayoreo AS \"precioMayoreo\", p.cantidadmayoreo AS \"cantidadMayoreo\", 
    p.marca, p.categoria, p.fecha_entrada, 
    COALESCE(c.nombrecategoria, 'NO ENCONTRADA') AS \"nombreCategoria\", 
    COALESCE(m.nombremarca, 'NO ENCONTRADA') AS \"nombreMarca\" 
    FROM productos p
    LEFT JOIN categorias c ON c.id = p.categoria
    LEFT JOIN marcas m ON m.id = p.marca";
    return selectQuery($sentencia);
}

function obtenerProductoPorId($id) {
    $sentencia = "SELECT 
    id, codigo, nombre, preciocompra AS \"precioCompra\", precioventa AS \"precioVenta\", existencia, 
    vendidomayoreo AS \"vendidoMayoreo\", preciomayoreo AS \"precioMayoreo\", cantidadmayoreo AS \"cantidadMayoreo\", 
    marca, categoria, fecha_entrada 
    FROM productos WHERE id = ?";
    return selectRegresandoObjeto($sentencia, [$id]);
}

function editarProducto($producto) {
    $sentencia = "UPDATE productos SET codigo = ?, nombre = ?, preciocompra = ?, precioventa = ?, existencia = ?, vendidomayoreo = ?, preciomayoreo = ?, cantidadmayoreo = ?, marca = ?, categoria = ?, fecha_entrada = ? WHERE id = ?";
    $parametros = [
        $producto->codigo, 
        $producto->nombre, 
        (float)$producto->precioCompra, 
        (float)$producto->precioVenta, 
        (float)$producto->existencia, 
        (int)$producto->vendidoMayoreo, 
        (float)$producto->precioMayoreo, 
        (float)$producto->cantidadMayoreo, 
        (int)$producto->marca, 
        (int)$producto->categoria, 
        $producto->fecha_entrada, 
        $producto->id
    ];
    $resultado = editar($sentencia, $parametros);
    if ($resultado) {
        registrarLog("EDITAR PRODUCTO", "Se actualizó el producto: " . $producto->nombre);
    }
    return $resultado;
}

function eliminarProducto($id) {
    $producto = obtenerProductoPorId($id);
    $sentencia = "DELETE FROM productos WHERE id = ?";
    $resultado = eliminar($sentencia, [$id]);
    if ($resultado) {
        registrarLog("ELIMINAR PRODUCTO", "Se eliminó el producto: " . ($producto->nombre ?? "ID $id"));
    }
    return $resultado;
}
