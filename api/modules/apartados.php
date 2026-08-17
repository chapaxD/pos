<?php

function calcularIngresosPendientes() {
    $sentencia = "SELECT COALESCE(SUM(porpagar), 0) AS pendientes FROM cuentas_apartados";
    return selectRegresandoObjeto($sentencia)->pendientes;
}

function abonarACuentaApartado($total, $id) {
    $sentencia = "UPDATE cuentas_apartados SET pagado = pagado + ?, porpagar = porpagar - ? WHERE id = ?";
    $parametros = [$total, $total, $id];
    $abono = editar($sentencia, $parametros);
    $verificarSiLiquida = verificarSiLiquidaApartado($id);
    if ($abono || $verificarSiLiquida) return true;
}

function verificarSiLiquidaApartado($id) {
    $sentencia = "SELECT * FROM cuentas_apartados WHERE id = ?";
    $apartado = selectRegresandoObjeto($sentencia, [$id]);
    $total = $apartado->porpagar;
    if ($total <= 0) {
        $productos  = obtenerProductosVendidos($id, 'apartado');
        $descontados = descontarProductos($productos);
        if (count($descontados) > 0) return true;
    }
}

function obtenerTotalCuentasApartados($filtros, $tipo) {
    $sentencia = "SELECT SUM(total) AS total FROM cuentas_apartados WHERE tipo = ?";
    $parametros = [$tipo];
    if ($filtros->fechaInicio) {
        $sentencia .= " AND (fecha::DATE >= ? AND fecha::DATE <= ?)";
        array_push($parametros, $filtros->fechaInicio);
        array_push($parametros, $filtros->fechaFin);
    }
    return selectRegresandoObjeto($sentencia, $parametros)->total;
}

function obtenerTotalPorPagarCuentasApartados($filtros, $tipo) {
    $sentencia = "SELECT SUM(porpagar) AS porpagar FROM cuentas_apartados WHERE tipo = ?";
    $parametros = [$tipo];

    if ($filtros->fechaInicio) {
        $sentencia .= " AND (fecha::DATE >= ? AND fecha::DATE <= ?)";
        array_push($parametros, $filtros->fechaInicio);
        array_push($parametros, $filtros->fechaFin);
    }
    return selectRegresandoObjeto($sentencia, $parametros)->porpagar;
}

function obtenerPagosCuentasApartados($filtros, $tipo) {
    $sentencia = "SELECT SUM(pagado) AS totalpagos FROM cuentas_apartados WHERE tipo = ?";
    $parametros = [$tipo];
    if ($filtros->fechaInicio) {
        $sentencia .= " AND (fecha::DATE >= ? AND fecha::DATE <= ?)";
        array_push($parametros, $filtros->fechaInicio);
        array_push($parametros, $filtros->fechaFin);
    }
    return selectRegresandoObjeto($sentencia, $parametros)->totalpagos;
}

function obtenerCuentasApartados($filtros, $tipo) {
    $sentencia = "SELECT ca.id, ca.fecha, ca.total, ca.pagado, ca.porpagar AS \"porPagar\", COALESCE(c.nombre, 'MOSTRADOR') AS \"nombreCliente\", COALESCE(u.usuario, 'NO ENCONTRADO') AS \"nombreUsuario\" 
		FROM cuentas_apartados ca
		LEFT JOIN clientes c ON c.id = ca.idcliente
		LEFT JOIN usuarios u ON u.id = ca.idusuario
		WHERE ca.tipo = ? 
		ORDER BY ca.id DESC";

    $parametros = [$tipo];

    if ($filtros->fechaInicio) {
        $sentencia .= " AND (ca.fecha::DATE >= ? AND ca.fecha::DATE <= ?)";
        array_push($parametros, $filtros->fechaInicio);
        array_push($parametros, $filtros->fechaFin);
    }
    $cuentas =  selectPrepare($sentencia, $parametros);
    return agregarProductosVendidos($cuentas, $tipo);
}

function agregarCuentaApartado($venta) {
    $sentencia = "INSERT INTO cuentas_apartados (fecha, total, pagado, porpagar, tipo, idcliente, idusuario) VALUES (?,?,?,?,?,?,?)";
    $parametros = [date("Y-m-d H:i:s"), $venta->total, $venta->pagado, $venta->porPagar, $venta->tipo, $venta->cliente, $venta->usuario];

    $registrado = insertar($sentencia, $parametros);
    if (!$registrado) return false;

    $idVenta = obtenerUltimoId('cuentas_apartados');
    $productosRegistrados = registrarProductosVendidos($venta->productos, $idVenta, $venta->tipo);
    if ($venta->tipo === 'cuenta') descontarProductos($venta->productos);
    if (count($productosRegistrados) > 0) return true;
}
