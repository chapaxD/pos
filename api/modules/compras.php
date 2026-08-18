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
    $resultados = [];
    foreach ($productos as $producto) {
        $actual = obtenerProductoPorId((int)$producto->id);
        if (!$actual) continue;

        $nuevoCosto = calcularCostoPromedioPonderado(
            $actual->existencia,
            $actual->precioCompra,
            $producto->cantidad,
            $producto->precioCompra
        );

        $sentencia = "UPDATE productos SET existencia = existencia + ?, preciocompra = ? WHERE id = ?";
        $parametros = [
            (float)$producto->cantidad,
            round($nuevoCosto, 2),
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
    $db = null;
    try {
        $id = (int)$id;
        $db = conectarBD();
        $db->beginTransaction();

        $stmt = $db->prepare(
            'SELECT dc.cantidad, dc.idproducto, p.nombre, p.existencia, p.preciocompra
             FROM detalle_compras dc
             INNER JOIN productos p ON p.id = dc.idproducto
             WHERE dc.idcompra = ?'
        );
        $stmt->execute([$id]);
        $detalle = $stmt->fetchAll();

        if (!$detalle) {
            throw new Exception('Compra no encontrada o sin productos asociados.');
        }

        $actualizaciones = [];
        foreach ($detalle as $linea) {
            $existenciaActual = (float)$linea->existencia;
            $cantidadRevertir = (float)$linea->cantidad;
            if ($existenciaActual < $cantidadRevertir) {
                throw new Exception(
                    'No se puede eliminar: stock insuficiente para "' . $linea->nombre .
                    '" (hay ' . $existenciaActual . ', se requieren ' . $cantidadRevertir . ' para revertir).'
                );
            }

            $idProducto = (int)$linea->idproducto;
            $nuevaExistencia = $existenciaActual - $cantidadRevertir;
            $costoHistorial = obtenerCostoPromedioDesdeHistorial($idProducto, $id);
            $nuevoCosto = $costoHistorial !== null ? $costoHistorial : (float)$linea->preciocompra;

            $actualizaciones[] = [
                'idProducto' => $idProducto,
                'existencia' => $nuevaExistencia,
                'costo' => $nuevoCosto,
            ];
        }

        $stmt = $db->prepare('DELETE FROM detalle_compras WHERE idcompra = ?');
        $stmt->execute([$id]);

        $stmt = $db->prepare('DELETE FROM compras WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            throw new Exception('Compra no encontrada.');
        }

        $stmt = $db->prepare('UPDATE productos SET existencia = ?, preciocompra = ? WHERE id = ?');
        foreach ($actualizaciones as $item) {
            $stmt->execute([$item['existencia'], $item['costo'], $item['idProducto']]);
        }

        $db->commit();
        registrarLog('COMPRA ELIMINADA', "Se eliminó la compra #$id y se revirtió el stock.");
        return ['ok' => true, 'mensaje' => 'Compra eliminada. Stock y costo promedio actualizados.'];
    } catch (Exception $e) {
        if ($db && $db->inTransaction()) {
            $db->rollBack();
        }
        return ['ok' => false, 'mensaje' => $e->getMessage()];
    }
}