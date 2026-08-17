<?php

function eliminarCotizacion($id) {
    $sentenciaEliminarCotizacion = "DELETE FROM cotizaciones WHERE id = ?";
    $cotizacionEliminada = eliminar($sentenciaEliminarCotizacion, $id);

    $sentenciaEliminarProductos = "DELETE FROM productos_vendidos WHERE idreferencia = ? AND tipo = 'cotiza'";
    $productosEliminados = eliminar($sentenciaEliminarProductos, $id);
    return $cotizacionEliminada && $productosEliminados;
}

function obtenerCotizaciones($filtros, $tipo) {
    $sentencia = "SELECT cot.id, cot.fecha, cot.total, COALESCE(c.nombre, 'MOSTRADOR') AS \"nombreCliente\", COALESCE(u.usuario, 'NO ENCONTRADO') AS \"nombreUsuario\", cot.convertida
		FROM cotizaciones cot
		LEFT JOIN clientes c ON c.id = cot.idcliente
		LEFT JOIN usuarios u ON u.id = cot.idusuario 
		WHERE 1=1 ";
    $parametros = [];

    if ($filtros->fechaInicio) {
        $sentencia .= " AND (cot.fecha::DATE >= ? AND cot.fecha::DATE <= ?)";
        array_push($parametros, $filtros->fechaInicio);
        array_push($parametros, $filtros->fechaFin);
    }

    $cotizaciones = selectPrepare($sentencia, $parametros);
    return agregarProductosVendidos($cotizaciones, $tipo);
}

function obtenerProductosDeCotizacion($idCotizacion) {
    $sql = "SELECT * FROM productos_vendidos WHERE idreferencia = ? AND tipo = 'cotiza'";
    return selectPrepare($sql, [$idCotizacion]);
}

function convertirCotizacionAVenta($idCotizacion, $pagado) {
    try {
        $db = conectarBD();
        $idCotizacion = (int)$idCotizacion;
        $pagado = (float)$pagado;
        if ($idCotizacion <= 0) throw new Exception("El ID de la cotización no es válido.");

        $db->beginTransaction();

        $sql = "SELECT c.*, u.id AS \"idUsuarioLog\" FROM cotizaciones c LEFT JOIN usuarios u ON u.id = c.idusuario WHERE c.id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$idCotizacion]);
        $cotizacion = $stmt->fetch();

        if (!$cotizacion) throw new Exception("Cotización no encontrada.");
        if ($cotizacion->convertida) throw new Exception("La cotización ya fue convertida en venta.");

        $idUsuario = (int)$cotizacion->idusuario;
        $idCliente = (isset($cotizacion->idcliente) && (int)$cotizacion->idcliente > 0) ? (int)$cotizacion->idcliente : null;

        $sql = "SELECT pv.*, p.existencia FROM productos_vendidos pv INNER JOIN productos p ON pv.idproducto = p.id WHERE pv.tipo = 'cotiza' AND pv.idreferencia = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$idCotizacion]);
        $productos = $stmt->fetchAll();

        if (!$productos) throw new Exception("No hay productos asociados a esta cotización.");

        foreach ($productos as $producto) {
            if ((float)$producto->existencia < (float)$producto->cantidad) throw new Exception("Stock insuficiente para producto ID {$producto->idproducto}.");
            $sql = "UPDATE productos SET existencia = existencia - ? WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->execute([(float)$producto->cantidad, (int)$producto->idproducto]);
        }

        $caja = obtenerCajaAbiertaPorUsuario($idUsuario);
        if (!$caja) throw new Exception("Debe abrir una caja antes de convertir la cotizaci\u00f3n en venta.");

        $fecha = date('Y-m-d H:i:s');
        $sql = "INSERT INTO ventas (fecha, total, pagado, idcliente, idusuario, idcotizacion, caja_id, metodo_pago) VALUES (?, ?, ?, ?, ?, ?, ?, 'efectivo')";
        $stmt = $db->prepare($sql);
        $stmt->execute([$fecha, (float)$cotizacion->total, $pagado, $idCliente, $idUsuario, $idCotizacion, $caja->id]);

        $idVenta = (int)$db->lastInsertId();
        registrarMovimientoCaja($caja->id, 'venta', 'ingreso', $cotizacion->total, 'efectivo', $idUsuario, 'Venta #' . $idVenta, 'venta', $idVenta);

        foreach ($productos as $producto) {
            $sql = "INSERT INTO productos_vendidos (cantidad, precio, idproducto, idreferencia, tipo) VALUES (?, ?, ?, ?, 'venta')";
            $stmt = $db->prepare($sql);
            $stmt->execute([(float)$producto->cantidad, (float)$producto->precio, (int)$producto->idproducto, $idVenta]);
        }

        $sql = "UPDATE cotizaciones SET convertida = 1 WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$idCotizacion]);

        $db->commit();
        // La venta ya es visible para la conexión que calcula los acumulados.
        calcularTotalesCaja($caja->id);
        return ['status' => 'success', 'mensaje' => 'Cotización convertida exitosamente.'];
    } catch (Exception $e) {
        if ($db && $db->inTransaction()) $db->rollBack();
        error_log("Error en convertirCotizacionAVenta: " . $e->getMessage());
        return ['status' => 'error', 'mensaje' => $e->getMessage()];
    }
}

function agregarCotizacion($venta) {
    $sentencia = "INSERT INTO cotizaciones(fecha, total, idcliente, idusuario, convertida) VALUES (?,?,?,?,?)";
    $parametros = [date("Y-m-d H:i:s"), $venta->total, $venta->cliente, $venta->usuario, 0];
    $registrado = insertar($sentencia, $parametros);
    $idCotizacion = obtenerUltimoId('cotizaciones');
    $productosRegistrados = registrarProductosVendidos($venta->productos, $idCotizacion, 'cotizacion');
    if (count($productosRegistrados) > 0) return true;
}
