<?php

function obtenerVentasPorDiaMes($mes, $anio) {
    $sentencia = "SELECT TO_CHAR(fecha, 'YYYY-MM-DD') AS dia, SUM(total) AS \"totalVentas\" FROM ventas 
	WHERE EXTRACT(MONTH FROM fecha) = ? AND EXTRACT(YEAR FROM fecha) = ?
	GROUP BY dia";
    return selectPrepare($sentencia, [$mes, $anio]);
}

function obtenerTotalesVentasPorMes($anio) {
    $sentencia = "SELECT EXTRACT(MONTH FROM fecha) AS mes, SUM(total) AS \"totalVentas\" FROM ventas 
        WHERE EXTRACT(YEAR FROM fecha) = ? 
        GROUP BY EXTRACT(MONTH FROM fecha) ORDER BY mes ASC";
    return selectPrepare($sentencia, [$anio]);
}

function obtenerTotalesComprasPorMes($anio) {
    // Las compras deben salir del historial real de compras, no del stock y
    // costo actuales de productos (que cambian con cada reposición).
    $sentencia = "SELECT EXTRACT(MONTH FROM c.fecha) AS mes,
                    COALESCE(SUM(dc.cantidad * dc.precio_compra), 0) AS \"totalCompras\"
          FROM compras c
          INNER JOIN detalle_compras dc ON dc.idcompra = c.id
          WHERE EXTRACT(YEAR FROM c.fecha) = ?
          GROUP BY EXTRACT(MONTH FROM c.fecha)
          ORDER BY mes ASC";
    return selectPrepare($sentencia, [$anio]);
}

function obtenerUtilidadPorMes($anio) {
    asegurarTablaInventarioInicial();
    $costoHistorico = sqlCostoHistoricoEnFecha('p', 'pv', 'v');
    $sentencia = "SELECT EXTRACT(MONTH FROM v.fecha) AS mes,
                    SUM(pv.cantidad * (pv.precio - ({$costoHistorico}))) AS \"utilidad\"
                  FROM productos_vendidos pv
                  INNER JOIN ventas v ON v.id = pv.idreferencia AND pv.tipo = 'venta'
                  INNER JOIN productos p ON p.id = pv.idproducto
                  WHERE EXTRACT(YEAR FROM v.fecha) = ?
                  GROUP BY EXTRACT(MONTH FROM v.fecha)
                  ORDER BY mes ASC";
    return selectPrepare($sentencia, [$anio]);
}

function calcularTotalIngresos() {
    $sentencia = "SELECT (SELECT SUM(total) FROM ventas) + (SELECT SUM(pagado) FROM cuentas_apartados) AS \"totalIngresos\"";
    return selectRegresandoObjeto($sentencia)->totalIngresos;
}

function calcularTotalIngresosHoy() {
    $sentencia = "SELECT 
	(SELECT COALESCE(SUM(total),0) FROM ventas WHERE fecha::DATE = CURRENT_DATE) + 
	(SELECT COALESCE(SUM(pagado),0) FROM cuentas_apartados WHERE fecha::DATE = CURRENT_DATE) AS \"totalIngresos\"";
    return selectRegresandoObjeto($sentencia)->totalIngresos;
}

function calcularTotalIngresosSemana() {
    $sentencia = "SELECT 
	(SELECT COALESCE(SUM(total),0) FROM ventas WHERE EXTRACT(WEEK FROM fecha) = EXTRACT(WEEK FROM CURRENT_TIMESTAMP)) + 
	(SELECT COALESCE(SUM(pagado),0) FROM cuentas_apartados WHERE EXTRACT(WEEK FROM fecha) = EXTRACT(WEEK FROM CURRENT_TIMESTAMP)) AS \"totalIngresos\"";
    return selectRegresandoObjeto($sentencia)->totalIngresos;
}

function calcularTotalIngresosMes() {
    $sentencia = "SELECT 
	(SELECT COALESCE(SUM(total),0) FROM ventas WHERE EXTRACT(MONTH FROM fecha) = EXTRACT(MONTH FROM CURRENT_DATE) AND EXTRACT(YEAR FROM fecha) = EXTRACT(YEAR FROM CURRENT_DATE)) + 
	(SELECT COALESCE(SUM(pagado),0) FROM cuentas_apartados WHERE EXTRACT(MONTH FROM fecha) = EXTRACT(MONTH FROM CURRENT_DATE) AND EXTRACT(YEAR FROM fecha) = EXTRACT(YEAR FROM CURRENT_DATE)) AS \"totalIngresos\"";
    return selectRegresandoObjeto($sentencia)->totalIngresos;
}

function obtenerTotalVentas($filtros) {
    $fechaInicio = ($filtros->fechaInicio === "") ? FECHA_HOY : $filtros->fechaInicio;
    $fechaFin = ($filtros->fechaFin === "") ? FECHA_HOY : $filtros->fechaFin;
    $sentencia = "SELECT SUM(total) AS \"totalVentas\" FROM ventas WHERE fecha::DATE >= ? AND fecha::DATE <= ?";
    $parametros = [$fechaInicio, $fechaFin];
    return selectRegresandoObjeto($sentencia, $parametros)->totalVentas;
}

function obtenerTotalVentasPorMesUsuario($idUsuario, $anio) {
    $sentencia = "SELECT EXTRACT(MONTH FROM fecha) AS mes, SUM(total) AS \"totalVentas\" FROM ventas 
        WHERE EXTRACT(YEAR FROM fecha) = ? AND idusuario = ?
        GROUP BY EXTRACT(MONTH FROM fecha) ORDER BY mes ASC";
    $parametros = [$anio, $idUsuario];
    return selectPrepare($sentencia, $parametros);
}

function calcularTotalIngresosUsuario($idUsuario) {
    $sentencia = "SELECT 
	(SELECT COALESCE(SUM(total),0) FROM ventas WHERE idusuario = ?) + 
	(SELECT COALESCE(SUM(pagado),0) FROM cuentas_apartados WHERE idusuario = ?) AS \"totalIngresos\"";
    $parametros = [$idUsuario, $idUsuario];
    return selectRegresandoObjeto($sentencia, $parametros)->totalIngresos;
}

function calcularTotalIngresosHoyUsuario($idUsuario) {
    $sentencia = "SELECT 
	(SELECT COALESCE(SUM(total),0) FROM ventas WHERE fecha::DATE = CURRENT_DATE AND idusuario = ?) + 
	(SELECT COALESCE(SUM(pagado),0) FROM cuentas_apartados WHERE fecha::DATE = CURRENT_DATE AND idusuario = ?) AS \"totalIngresos\"";
    $parametros = [$idUsuario, $idUsuario];
    return selectRegresandoObjeto($sentencia, $parametros)->totalIngresos;
}

function calcularTotalIngresosSemanaUsuario($idUsuario) {
    $sentencia = "SELECT 
	(SELECT COALESCE(SUM(total),0) FROM ventas WHERE EXTRACT(WEEK FROM fecha) = EXTRACT(WEEK FROM CURRENT_TIMESTAMP) AND idusuario = ?) + 
	(SELECT COALESCE(SUM(pagado),0) FROM cuentas_apartados WHERE EXTRACT(WEEK FROM fecha) = EXTRACT(WEEK FROM CURRENT_TIMESTAMP) AND idusuario = ?) AS \"totalIngresos\"";
    $parametros = [$idUsuario, $idUsuario];
    return selectRegresandoObjeto($sentencia, $parametros)->totalIngresos;
}

function calcularTotalIngresosMesUsuario($idUsuario) {
    $sentencia = "SELECT 
	(SELECT COALESCE(SUM(total),0) FROM ventas WHERE EXTRACT(MONTH FROM fecha) = EXTRACT(MONTH FROM CURRENT_DATE) AND EXTRACT(YEAR FROM fecha) = EXTRACT(YEAR FROM CURRENT_DATE) AND idusuario = ?) + 
	(SELECT COALESCE(SUM(pagado),0) FROM cuentas_apartados WHERE EXTRACT(MONTH FROM fecha) = EXTRACT(MONTH FROM CURRENT_DATE) AND EXTRACT(YEAR FROM fecha) = EXTRACT(YEAR FROM CURRENT_DATE) AND idusuario = ?) AS \"totalIngresos\"";
    $parametros = [$idUsuario, $idUsuario];
    return selectRegresandoObjeto($sentencia, $parametros)->totalIngresos;
}

function obtenerVentasPorUsuario() {
    $sentencia = "SELECT u.usuario, SUM(v.total) AS \"totalVentas\" FROM ventas v
	INNER JOIN usuarios u ON u.id = v.idusuario
	GROUP BY u.id, u.usuario";
    return selectQuery($sentencia);
}

function obtenerVentas($filtros) {
    $fechaInicio = ($filtros->fechaInicio === "") ? FECHA_HOY : $filtros->fechaInicio;
    $fechaFin = ($filtros->fechaFin === "") ? FECHA_HOY : $filtros->fechaFin;
    $sentencia = "SELECT v.id, v.fecha, v.total, v.pagado, COALESCE(v.metodo_pago, 'efectivo') AS \"metodoPago\", COALESCE(c.nombre, 'MOSTRADOR') AS \"nombreCliente\", COALESCE(u.usuario, 'NO ENCONTRADO') AS \"nombreUsuario\" 
		FROM ventas v
		LEFT JOIN clientes c ON c.id = v.idcliente
		LEFT JOIN usuarios u ON u.id = v.idusuario
		WHERE v.fecha::DATE >= ? AND v.fecha::DATE <= ?
		ORDER BY v.id DESC";
    $parametros = [$fechaInicio, $fechaFin];
    $ventas =  selectPrepare($sentencia, $parametros);
    return agregarProductosVendidos($ventas, 'venta');
}

function terminarVenta($venta) {
    $tipo = $venta->tipo;

    switch ($tipo) {
        case 'venta':
            return vender($venta);
            break;

        case 'cuenta':
            return agregarCuentaApartado($venta);
            break;

        case 'apartado':
            return agregarCuentaApartado($venta);
            break;

        case 'cotiza':
            return agregarCotizacion($venta);
            break;

        default:
            return false;
            break;
    }
}

function vender($venta) {
    $venta->cliente = (isset($venta->cliente)) ? $venta->cliente : 0;
    $metodoPago = isset($venta->metodoPago) ? strtolower($venta->metodoPago) : 'efectivo';
    $metodosPermitidos = ['efectivo', 'qr', 'tarjeta', 'transferencia'];
    if (!in_array($metodoPago, $metodosPermitidos, true)) {
        throw new Exception('M\u00e9todo de pago no v\u00e1lido.');
    }

    // Una venta no puede quedar "flotando": se asigna a la caja abierta del cajero.
    $caja = obtenerCajaAbiertaPorUsuario($venta->usuario);
    if (!$caja) {
        throw new Exception('Debe abrir una caja antes de registrar una venta.');
    }

    // Si la venta proviene de una cotización, agregamos el idCotizacion
    $idCotizacion = isset($venta->idCotizacion) ? $venta->idCotizacion : null;

    $sentencia = "INSERT INTO ventas (fecha, total, pagado, idcliente, idusuario, idcotizacion, caja_id, metodo_pago) VALUES (?,?,?,?,?,?,?,?)";
    $parametros = [date("Y-m-d H:i:s"), (float)$venta->total, (float)$venta->pagado, (int)$venta->cliente, (int)$venta->usuario, $idCotizacion, (int)$caja->id, $metodoPago];
    $registrado = insertar($sentencia, $parametros);

    if (!$registrado) return false;
    
    $idVenta = obtenerUltimoId('ventas');
    registrarMovimientoCaja($caja->id, 'venta', 'ingreso', $venta->total, $metodoPago, $venta->usuario, 'Venta #' . $idVenta, 'venta', $idVenta);
    calcularTotalesCaja($caja->id);
    registrarLog("VENTA REALIZADA", "Venta #" . $idVenta . " por un total de: " . $venta->total);

    // Si proviene de una cotización, actualizamos el estado de la cotización a 'convertida'
    if ($idCotizacion) {
        $sentenciaUpdate = "UPDATE cotizaciones SET convertida = 1 WHERE id = ?";
        insertar($sentenciaUpdate, [$idCotizacion]);
    }

    $productosRegistrados = registrarProductosVendidos($venta->productos, $idVenta, 'venta');
    $productosEditados = descontarProductos($venta->productos);

    if (count($productosRegistrados) > 0 && count($productosEditados) > 0) return true;
}

function registrarProductosVendidos($productos, $idReferencia, $tipo) {
    $sentencia = "INSERT INTO productos_vendidos (cantidad, precio, idproducto, idreferencia, tipo) VALUES(?,?,?,?,?)";
    $resultados = [];

    foreach ($productos as $producto) {
        $parametros = [(float)$producto->cantidad, (float)$producto->precio, (int)$producto->id, (int)$idReferencia, $tipo];
        $productoRegistrado = insertar($sentencia, $parametros);
        if ($productoRegistrado) array_push($resultados, 1);
    }

    return $resultados;
}

function descontarProductos($productos) {
    $sentencia = "UPDATE productos SET existencia = existencia - ? WHERE id = ?";
    $resultados = [];
    foreach ($productos as $producto) {
        $parametros = [(float)$producto->cantidad, (int)$producto->id];
        $resultado = editar($sentencia, $parametros);
        if ($resultado) array_push($resultados, 1);
    }
    return $resultados;
}

function obtenerProductosVendidos($id, $tipo) {
    $sentencia = "SELECT pv.cantidad, pv.precio, p.nombre, p.preciocompra AS \"precioCompra\", p.id
	FROM productos_vendidos pv
	LEFT JOIN productos p ON p.id = pv.idproducto
	WHERE pv.idreferencia = ? AND pv.tipo = ?";
    $parametros = [$id, $tipo];
    return selectPrepare($sentencia, $parametros);
}

function agregarProductosVendidos($arreglo, $tipo) {
    foreach ($arreglo as $item) {
        $item->productos = obtenerProductosVendidos($item->id, $tipo);
    }
    return $arreglo;
}

function obtenerVentasPorMesYProducto() {
    $sentencia = "SELECT 
                    TO_CHAR(v.fecha, 'YYYY-MM') AS mes, 
                    p.nombre AS nombre_producto, 
                    SUM(pv.cantidad) AS cantidad_vendida
                  FROM productos_vendidos pv
                  JOIN productos p ON pv.idproducto = p.id
                  JOIN ventas v ON pv.idreferencia = v.id AND pv.tipo = 'venta'
                  GROUP BY TO_CHAR(v.fecha, 'YYYY-MM'), p.nombre
                  ORDER BY mes, nombre_producto";

    return selectQuery($sentencia, []);
}

function obtenerTotalesVentasMensualesParaAnalisis() {
    $sentencia = "SELECT TO_CHAR(fecha, 'YYYY-MM') AS mes, COALESCE(SUM(total), 0) AS total_ventas
        FROM ventas
        GROUP BY TO_CHAR(fecha, 'YYYY-MM')
        ORDER BY mes ASC";
    return selectQuery($sentencia);
}

function obtenerDatosVentasCrudos() {
    $sentencia = "
        SELECT 
            pv.id AS id_proceso, 
            pv.idproducto AS articulo_id, 
            pv.cantidad, 
            pv.precio AS precio_unitario, 
            (pv.cantidad * pv.precio) AS total, 
            pv.tipo AS accion, 
            v.fecha, 
            p.nombre AS nombre_producto, 
            c.nombrecategoria AS categoria, 
            m.nombremarca AS marca
        FROM 
            productos_vendidos pv
        JOIN 
            productos p ON pv.idproducto = p.id
        LEFT JOIN 
            categorias c ON p.categoria = c.id
        LEFT JOIN 
            marcas m ON p.marca = m.id
        LEFT JOIN 
            ventas v ON pv.idreferencia = v.id AND pv.tipo = 'venta'";

    return selectQuery($sentencia, []);
}

function procesarDatosVentas($data) {
    $inventory_duration = [];
    $profit_data = [];
    $sales_data = [];

    foreach ($data as $row) {
        if (!isset($row['articulo_id'], $row['cantidad'], $row['fecha'], $row['accion'], $row['precio_unitario'])) {
            continue;
        }

        $date = new DateTime($row['fecha']);
        $article = $row['articulo_id'];
        $quantity = $row['cantidad'];

        if ($row['accion'] == 'venta') {
            if (!isset($profit_data[$article])) {
                $profit_data[$article] = ['price' => 0, 'quantity' => 0];
            }
            $profit_data[$article]['price'] = $row['precio_unitario'];
            $profit_data[$article]['quantity'] += $quantity;

            if (!isset($sales_data[$article])) {
                $sales_data[$article] = [];
            }
            $sales_data[$article][] = [
                'date' => $date->format('Y-m-d'),
                'quantity' => $quantity
            ];

            if (!isset($inventory_duration[$article])) {
                $inventory_duration[$article] = [];
            }
            $inventory_duration[$article][] = [
                'venta_fecha' => $date->getTimestamp(),
                'cantidad' => $quantity
            ];
        }
    }

    return [
        'inventory_duration' => $inventory_duration,
        'profit_data' => $profit_data,
        'sales_data' => $sales_data
    ];
}

function obtenerDatosVentasAnalizados() {
    $datosCrudos = obtenerDatosVentasCrudos();
    return procesarDatosVentas($datosCrudos);
}

function obtenerProductosMasVendidos($limite) {
    $sentencia = "SELECT SUM(pv.cantidad * pv.precio) AS total, SUM(pv.cantidad) AS unidades,
	p.nombre FROM productos_vendidos pv INNER JOIN productos p ON p.id = pv.idproducto
	WHERE pv.tipo = 'venta'
	GROUP BY pv.idproducto, p.nombre
	ORDER BY total DESC
	LIMIT ?";
    return selectPrepare($sentencia, [$limite]);
}
