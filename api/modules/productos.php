<?php

function calcularCostoPromedioPonderado($existenciaActual, $costoActual, $cantidadNueva, $costoNuevo) {
    $existenciaActual = (float)$existenciaActual;
    $costoActual = (float)$costoActual;
    $cantidadNueva = (float)$cantidadNueva;
    $costoNuevo = (float)$costoNuevo;
    $totalExistencia = $existenciaActual + $cantidadNueva;

    if ($totalExistencia <= 0) return $costoNuevo;
    if ($existenciaActual <= 0) return $costoNuevo;

    return (($existenciaActual * $costoActual) + ($cantidadNueva * $costoNuevo)) / $totalExistencia;
}

function productoTieneHistorialCosto($idProducto) {
    $compras = selectRegresandoObjeto(
        'SELECT COUNT(*) AS total FROM detalle_compras WHERE idproducto = ?',
        [(int)$idProducto]
    );
    if ($compras && (int)$compras->total > 0) return true;

    asegurarTablaInventarioInicial();
    $inicial = selectRegresandoObjeto(
        'SELECT COUNT(*) AS total FROM inventario_inicial WHERE idproducto = ?',
        [(int)$idProducto]
    );
    return $inicial && (int)$inicial->total > 0;
}

function obtenerCostoPromedioDesdeHistorial($idProducto, $excluirIdCompra = null) {
    asegurarTablaInventarioInicial();
    $params = [(int)$idProducto];
    $filtroCompra = '';
    if ($excluirIdCompra) {
        $filtroCompra = ' AND dc.idcompra != ?';
        $params[] = (int)$excluirIdCompra;
    }
    $params[] = (int)$idProducto;

    $row = selectRegresandoObjeto(
        "SELECT SUM(mov.cantidad * mov.costo) / NULLIF(SUM(mov.cantidad), 0) AS costo
        FROM (
            SELECT dc.cantidad, dc.precio_compra AS costo
            FROM detalle_compras dc
            WHERE dc.idproducto = ?{$filtroCompra}
            UNION ALL
            SELECT ii.cantidad, ii.costo_unitario AS costo
            FROM inventario_inicial ii
            WHERE ii.idproducto = ?
        ) mov",
        $params
    );

    return ($row && $row->costo !== null) ? round((float)$row->costo, 2) : null;
}

function sqlCostoHistoricoEnFecha($aliasProducto, $aliasProductoVendido, $aliasVenta) {
    return "COALESCE((
        SELECT SUM(mov.cantidad * mov.costo) / NULLIF(SUM(mov.cantidad), 0)
        FROM (
            SELECT dc.cantidad, dc.precio_compra AS costo
            FROM detalle_compras dc
            INNER JOIN compras co ON co.id = dc.idcompra
            WHERE dc.idproducto = {$aliasProductoVendido}.idproducto
              AND co.fecha <= {$aliasVenta}.fecha
            UNION ALL
            SELECT ii.cantidad, ii.costo_unitario AS costo
            FROM inventario_inicial ii
            WHERE ii.idproducto = {$aliasProductoVendido}.idproducto
              AND ii.fecha <= {$aliasVenta}.fecha
        ) mov
    ), {$aliasProducto}.preciocompra)";
}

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
        0, // El alta de catálogo nunca incorpora stock.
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

function asegurarTablaInventarioInicial() {
    $db = conectarBD();
    $db->exec('CREATE TABLE IF NOT EXISTS inventario_inicial (
        id SERIAL PRIMARY KEY,
        idproducto INTEGER NOT NULL REFERENCES productos(id),
        cantidad NUMERIC(12,2) NOT NULL CHECK (cantidad > 0),
        costo_unitario NUMERIC(12,2) NOT NULL CHECK (costo_unitario >= 0),
        idusuario INTEGER NOT NULL,
        observacion TEXT NULL,
        fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
}

function registrarInventarioInicial($movimiento) {
    asegurarTablaInventarioInicial();
    $producto = obtenerProductoPorId($movimiento->idProducto);
    if (!$producto || (float)$producto->existencia > 0) return false;

    $yaRegistrado = selectRegresandoObjeto('SELECT id FROM inventario_inicial WHERE idproducto = ? LIMIT 1', [(int)$movimiento->idProducto]);
    if ($yaRegistrado || (float)$movimiento->cantidad <= 0 || (float)$movimiento->costoUnitario < 0) return false;

    $registro = insertar(
        'INSERT INTO inventario_inicial (idproducto, cantidad, costo_unitario, idusuario, observacion) VALUES (?, ?, ?, ?, ?)',
        [(int)$movimiento->idProducto, (float)$movimiento->cantidad, (float)$movimiento->costoUnitario, (int)$movimiento->idUsuario, $movimiento->observacion ?? null]
    );
    if (!$registro) return false;

    $actualizado = editar('UPDATE productos SET existencia = ?, preciocompra = ?, fecha_entrada = CURRENT_TIMESTAMP WHERE id = ?', [(float)$movimiento->cantidad, (float)$movimiento->costoUnitario, (int)$movimiento->idProducto]);
    if ($actualizado) registrarLog('INVENTARIO INICIAL', 'Carga inicial de ' . $movimiento->cantidad . ' unidades para ' . $producto->nombre);
    return $actualizado;
}

function obtenerProductos() {
    asegurarTablaInventarioInicial();
    $sentencia = "SELECT 
    p.id, p.codigo, p.nombre, p.preciocompra AS \"precioCompra\", p.precioventa AS \"precioVenta\", p.existencia, 
    p.vendidomayoreo AS \"vendidoMayoreo\", p.preciomayoreo AS \"precioMayoreo\", p.cantidadmayoreo AS \"cantidadMayoreo\", 
    p.marca, p.categoria, p.fecha_entrada, 
    COALESCE(c.nombrecategoria, 'NO ENCONTRADA') AS \"nombreCategoria\", 
    COALESCE(m.nombremarca, 'NO ENCONTRADA') AS \"nombreMarca\",
    (
        EXISTS (SELECT 1 FROM detalle_compras dc WHERE dc.idproducto = p.id)
        OR EXISTS (SELECT 1 FROM inventario_inicial ii WHERE ii.idproducto = p.id)
    ) AS \"costoBloqueado\"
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
    $producto = selectRegresandoObjeto($sentencia, [$id]);
    if ($producto) {
        $producto->costoBloqueado = productoTieneHistorialCosto($producto->id);
    }
    return $producto;
}

function editarProducto($producto) {
    $existente = obtenerProductoPorId($producto->id);
    if (!$existente) return false;

    $precioCompra = (float)$producto->precioCompra;
    if (productoTieneHistorialCosto($producto->id)) {
        $precioCompra = (float)$existente->precioCompra;
    }

    $sentencia = "UPDATE productos SET codigo = ?, nombre = ?, preciocompra = ?, precioventa = ?, vendidomayoreo = ?, preciomayoreo = ?, cantidadmayoreo = ?, marca = ?, categoria = ?, fecha_entrada = ? WHERE id = ?";
    $parametros = [
        $producto->codigo, 
        $producto->nombre, 
        $precioCompra, 
        (float)$producto->precioVenta, 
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
