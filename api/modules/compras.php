<?php

/**
 * MÓDULO DE COMPRAS
 * Gestión de compras a proveedores
 */

function registrarCompra($compra) {
    // Insertar la compra
    $sentencia = "INSERT INTO compras (fecha, total, idproveedor, idusuario, observacion) 
                  VALUES (NOW(), ?, ?, ?, ?)";
    $total = (float)$compra->total;
    $idProveedor = (int)$compra->idProveedor;
    $idUsuario = (int)$compra->idUsuario;
    $observacion = $compra->observacion ?? '';
    
    $id = insertar($sentencia, [$total, $idProveedor, $idUsuario, $observacion]);
    if (!$id) return false;
    
    $idCompra = obtenerUltimoId('compras');
    
    // Insertar detalle y actualizar stock
    $productosRegistrados = registrarDetalleCompra($compra->productos, $idCompra);
    $stockActualizado = aumentarStockProductos($compra->productos);
    
    if ($productosRegistrados && $stockActualizado) {
        registrarLog("COMPRA REGISTRADA", "Compra #$idCompra a proveedor por Bs. $total");
        return $idCompra;
    }
    return false;
}

function registrarDetalleCompra($productos, $idCompra) {
    $sentencia = "INSERT INTO detalle_compras (cantidad, precio_compra, idproducto, idcompra) 
                  VALUES (?, ?, ?, ?)";
    $resultados = [];
    foreach ($productos as $producto) {
        $parametros = [
            (float)$producto->cantidad,
            (float)$producto->precioCompra,
            (int)$producto->id,
            (int)$idCompra
        ];
        $ok = insertar($sentencia, $parametros);
        if ($ok) $resultados[] = 1;
    }
    return count($resultados) > 0;
}

function aumentarStockProductos($productos) {
    $sentencia = "UPDATE productos SET existencia = existencia + ?, preciocompra = ? WHERE id = ?";
    $resultados = [];
    foreach ($productos as $producto) {
        $parametros = [
            (float)$producto->cantidad,
            (float)$producto->precioCompra,
            (int)$producto->id
        ];
        $ok = editar($sentencia, $parametros);
        if ($ok) $resultados[] = 1;
    }
    return count($resultados) > 0;
}

function obtenerCompras() {
    $sentencia = "SELECT 
                    c.id, 
                    TO_CHAR(c.fecha, 'YYYY-MM-DD HH24:MI') AS fecha,
                    c.total,
                    c.observacion,
                    COALESCE(pv.nombre, 'PROVEEDOR ELIMINADO') AS nombre_proveedor,
                    COALESCE(u.usuario, 'USUARIO ELIMINADO') AS nombre_usuario
                  FROM compras c
                  LEFT JOIN proveedores pv ON pv.id = c.idproveedor
                  LEFT JOIN usuarios u ON u.id = c.idusuario
                  ORDER BY c.id DESC";
    $compras = selectQuery($sentencia);
    return agregarDetalleCompras($compras);
}

function obtenerComprasPorFiltros($filtros) {
    $fechaInicio = ($filtros->fechaInicio ?? '') === '' ? '1900-01-01' : $filtros->fechaInicio;
    $fechaFin = ($filtros->fechaFin ?? '') === '' ? '2100-12-31' : $filtros->fechaFin;
    
    $sentencia = "SELECT 
                    c.id, 
                    TO_CHAR(c.fecha, 'YYYY-MM-DD HH24:MI') AS fecha,
                    c.total,
                    c.observacion,
                    COALESCE(pv.nombre, 'PROVEEDOR ELIMINADO') AS nombre_proveedor,
                    COALESCE(u.usuario, 'USUARIO ELIMINADO') AS nombre_usuario
                  FROM compras c
                  LEFT JOIN proveedores pv ON pv.id = c.idproveedor
                  LEFT JOIN usuarios u ON u.id = c.idusuario
                  WHERE c.fecha::DATE >= ? AND c.fecha::DATE <= ?
                  ORDER BY c.id DESC";
    $parametros = [$fechaInicio, $fechaFin];
    $compras = selectPrepare($sentencia, $parametros);
    return agregarDetalleCompras($compras);
}

function obtenerCompraPorId($id) {
    $sentencia = "SELECT 
                    c.id, 
                    TO_CHAR(c.fecha, 'YYYY-MM-DD HH24:MI') AS fecha,
                    c.total,
                    c.idproveedor,
                    c.observacion,
                    COALESCE(pv.nombre, 'PROVEEDOR ELIMINADO') AS nombre_proveedor,
                    COALESCE(u.usuario, 'USUARIO ELIMINADO') AS nombre_usuario
                  FROM compras c
                  LEFT JOIN proveedores pv ON pv.id = c.idproveedor
                  LEFT JOIN usuarios u ON u.id = c.idusuario
                  WHERE c.id = ?";
    return selectRegresandoObjeto($sentencia, [$id]);
}

function agregarDetalleCompras($compras) {
    foreach ($compras as $compra) {
        $compra->productos = obtenerDetalleCompra($compra->id);
    }
    return $compras;
}

function obtenerDetalleCompra($idCompra) {
    $sentencia = "SELECT 
                    dc.cantidad, 
                    dc.precio_compra AS precio_compra,
                    p.id AS id_producto,
                    p.nombre AS nombre_producto,
                    p.codigo AS codigo_producto
                  FROM detalle_compras dc
                  LEFT JOIN productos p ON p.id = dc.idproducto
                  WHERE dc.idcompra = ?";
    return selectPrepare($sentencia, [$idCompra]);
}

function obtenerTotalGastadoCompras($filtros) {
    $fechaInicio = ($filtros->fechaInicio ?? '') === '' ? '1900-01-01' : $filtros->fechaInicio;
    $fechaFin = ($filtros->fechaFin ?? '') === '' ? '2100-12-31' : $filtros->fechaFin;
    
    $sentencia = "SELECT COALESCE(SUM(total), 0) AS total_gastado FROM compras 
                  WHERE fecha::DATE >= ? AND fecha::DATE <= ?";
    return selectRegresandoObjeto($sentencia, [$fechaInicio, $fechaFin])->total_gastado;
}

function obtenerComprasPorProveedor($idProveedor) {
    $sentencia = "SELECT 
                    c.id, 
                    TO_CHAR(c.fecha, 'YYYY-MM-DD HH24:MI') AS fecha,
                    c.total,
                    c.observacion,
                    COALESCE(u.usuario, 'USUARIO ELIMINADO') AS nombre_usuario
                  FROM compras c
                  LEFT JOIN usuarios u ON u.id = c.idusuario
                  WHERE c.idproveedor = ?
                  ORDER BY c.id DESC
                  LIMIT 20";
    $compras = selectPrepare($sentencia, [$idProveedor]);
    return agregarDetalleCompras($compras);
}

function eliminarCompra($id) {
    // Primero eliminar detalle
    $sentenciaDetalle = "DELETE FROM detalle_compras WHERE idcompra = ?";
    eliminar($sentenciaDetalle, [$id]);
    
    // Luego eliminar compra
    $sentencia = "DELETE FROM compras WHERE id = ?";
    $resultado = eliminar($sentencia, [$id]);
    
    if ($resultado) {
        registrarLog("COMPRA ELIMINADA", "Se eliminó la compra #$id");
    }
    return $resultado;
}