<?php

function asegurarTablasCajas() {
    $db = conectarBD();

    $db->exec('CREATE TABLE IF NOT EXISTS cajas (
        id SERIAL PRIMARY KEY,
        fecha_apertura TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        fecha_cierre TIMESTAMP NULL,
        usuario_apertura INT NOT NULL,
        usuario_cierre INT NULL,
        monto_inicial NUMERIC(12,2) NOT NULL DEFAULT 0,
        monto_final NUMERIC(12,2) NULL,
        total_ventas NUMERIC(12,2) NOT NULL DEFAULT 0,
        total_gastos NUMERIC(12,2) NOT NULL DEFAULT 0,
        estado VARCHAR(20) NOT NULL DEFAULT \'abierta\',
        observacion TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )');

    $db->exec('CREATE TABLE IF NOT EXISTS caja_gastos (
        id SERIAL PRIMARY KEY,
        caja_id INT NOT NULL,
        concepto VARCHAR(255) NOT NULL,
        monto NUMERIC(12,2) NOT NULL DEFAULT 0,
        tipo VARCHAR(30) NOT NULL DEFAULT \'gasto\',
        usuario_id INT NOT NULL,
        observacion TEXT NULL,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )');

    // Las ventas se asignan a una caja concreta al momento de cobrarse. Esto evita
    // que un cierre histórico cambie por una venta cargada fuera de horario.
    $db->exec("ALTER TABLE ventas ADD COLUMN IF NOT EXISTS caja_id INTEGER NULL");
    $db->exec("ALTER TABLE ventas ADD COLUMN IF NOT EXISTS metodo_pago VARCHAR(20) NOT NULL DEFAULT 'efectivo'");
    $db->exec('CREATE TABLE IF NOT EXISTS caja_movimientos (
        id SERIAL PRIMARY KEY,
        caja_id INTEGER NOT NULL REFERENCES cajas(id),
        tipo VARCHAR(30) NOT NULL,
        naturaleza VARCHAR(10) NOT NULL CHECK (naturaleza IN (\'ingreso\', \'egreso\')),
        monto NUMERIC(12,2) NOT NULL CHECK (monto >= 0),
        metodo_pago VARCHAR(20) NOT NULL DEFAULT \'efectivo\',
        usuario_id INTEGER NOT NULL,
        referencia_tipo VARCHAR(30) NULL,
        referencia_id INTEGER NULL,
        concepto VARCHAR(255) NOT NULL,
        observacion TEXT NULL,
        fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $db->exec("ALTER TABLE cajas ADD COLUMN IF NOT EXISTS total_efectivo NUMERIC(12,2) NOT NULL DEFAULT 0");
    $db->exec("ALTER TABLE cajas ADD COLUMN IF NOT EXISTS total_otros_medios NUMERIC(12,2) NOT NULL DEFAULT 0");
    $db->exec("ALTER TABLE cajas ADD COLUMN IF NOT EXISTS total_salidas_efectivo NUMERIC(12,2) NOT NULL DEFAULT 0");
}

function obtenerCajaAbiertaPorUsuario($idUsuario) {
    asegurarTablasCajas();
    $sentencia = "SELECT * FROM cajas WHERE usuario_apertura = ? AND estado = 'abierta' ORDER BY id DESC LIMIT 1";
    return selectRegresandoObjeto($sentencia, [$idUsuario]);
}

function obtenerCajaPorId($idCaja) {
    asegurarTablasCajas();
    $sentencia = "SELECT * FROM cajas WHERE id = ?";
    return selectRegresandoObjeto($sentencia, [$idCaja]);
}

function calcularTotalesCaja($idCaja) {
    asegurarTablasCajas();
    $caja = obtenerCajaPorId($idCaja);

    if (!$caja) {
        return false;
    }

    $ventas = selectRegresandoObjeto("SELECT COALESCE(SUM(total), 0) AS total FROM ventas WHERE caja_id = ?", [$idCaja]);
    $movimientos = selectRegresandoObjeto(
        "SELECT
            COALESCE(SUM(CASE WHEN naturaleza = 'ingreso' AND metodo_pago = 'efectivo' THEN monto ELSE 0 END), 0) AS efectivo,
            COALESCE(SUM(CASE WHEN naturaleza = 'ingreso' AND metodo_pago <> 'efectivo' THEN monto ELSE 0 END), 0) AS otros_medios,
            COALESCE(SUM(CASE WHEN naturaleza = 'egreso' AND tipo = 'gasto' AND metodo_pago = 'efectivo' THEN monto ELSE 0 END), 0) AS gastos,
            COALESCE(SUM(CASE WHEN naturaleza = 'egreso' AND metodo_pago = 'efectivo' THEN monto ELSE 0 END), 0) AS salidas_efectivo
         FROM caja_movimientos WHERE caja_id = ?",
        [$idCaja]
    );

    editar(
        "UPDATE cajas SET total_ventas = ?, total_gastos = ?, total_efectivo = ?, total_otros_medios = ?, total_salidas_efectivo = ? WHERE id = ?",
        [(float)$ventas->total, (float)$movimientos->gastos, (float)$movimientos->efectivo, (float)$movimientos->otros_medios, (float)$movimientos->salidas_efectivo, $idCaja]
    );

    return true;
}

function registrarMovimientoCaja($cajaId, $tipo, $naturaleza, $monto, $metodoPago, $usuarioId, $concepto, $referenciaTipo = null, $referenciaId = null, $observacion = null) {
    asegurarTablasCajas();
    return insertar(
        'INSERT INTO caja_movimientos (caja_id, tipo, naturaleza, monto, metodo_pago, usuario_id, referencia_tipo, referencia_id, concepto, observacion) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [(int)$cajaId, $tipo, $naturaleza, (float)$monto, $metodoPago, (int)$usuarioId, $referenciaTipo, $referenciaId, $concepto, $observacion]
    );
}

function registrarMovimientoManualCaja($movimiento) {
    $tipos = ['deposito' => 'ingreso', 'retiro' => 'egreso'];
    if (!isset($tipos[$movimiento->tipo]) || (float)$movimiento->monto <= 0) return false;

    $caja = obtenerCajaAbiertaPorUsuario($movimiento->usuarioId);
    if (!$caja) return false;

    $resultado = registrarMovimientoCaja($caja->id, $movimiento->tipo, $tipos[$movimiento->tipo], $movimiento->monto, 'efectivo', $movimiento->usuarioId, $movimiento->concepto, null, null, $movimiento->observacion ?? null);
    calcularTotalesCaja($caja->id);
    registrarLog(strtoupper($movimiento->tipo) . ' DE CAJA', $movimiento->concepto . ' en caja #' . $caja->id);
    return $resultado ? obtenerResumenCaja($movimiento->usuarioId) : false;
}

function abrirCaja($caja) {
    asegurarTablasCajas();

    $abierta = obtenerCajaAbiertaPorUsuario($caja->usuarioId);
    if ($abierta) {
        calcularTotalesCaja($abierta->id);
        return $abierta;
    }

    $sentencia = "INSERT INTO cajas (fecha_apertura, usuario_apertura, monto_inicial, observacion, estado) VALUES (?, ?, ?, ?, 'abierta')";
    $resultado = insertar($sentencia, [date('Y-m-d H:i:s'), (int)$caja->usuarioId, (float)$caja->montoInicial, $caja->observacion ?? null]);

    if (!$resultado) {
        return false;
    }

    registrarMovimientoCaja($caja->id, 'gasto', 'egreso', $gasto->monto, 'efectivo', $gasto->usuarioId, $gasto->concepto, 'caja_gasto', null, $gasto->observacion ?? null);

    $idCaja = obtenerUltimoId('cajas');
    calcularTotalesCaja($idCaja);
    registrarLog('CAJA ABIERTA', 'Apertura de caja #' . $idCaja . ' por un monto inicial de ' . $caja->montoInicial);

    return obtenerCajaPorId($idCaja);
}

function registrarGastoCaja($gasto) {
    asegurarTablasCajas();
    $caja = obtenerCajaAbiertaPorUsuario($gasto->usuarioId);

    if (!$caja) {
        return false;
    }

    $sentencia = "INSERT INTO caja_gastos (caja_id, concepto, monto, tipo, usuario_id, observacion) VALUES (?, ?, ?, ?, ?, ?)";
    $resultado = insertar($sentencia, [
        (int)$caja->id,
        $gasto->concepto,
        (float)$gasto->monto,
        $gasto->tipo ?? 'gasto',
        (int)$gasto->usuarioId,
        $gasto->observacion ?? null
    ]);

    if (!$resultado) {
        return false;
    }

    calcularTotalesCaja($caja->id);
    registrarLog('GASTO DE CAJA', 'Gasto registrado en caja #' . $caja->id . ': ' . $gasto->concepto);

    return obtenerGastosCaja($caja->id);
}

function obtenerGastosCaja($idCaja) {
    asegurarTablasCajas();
    $sentencia = "SELECT * FROM caja_gastos WHERE caja_id = ? ORDER BY fecha DESC";
    return selectPrepare($sentencia, [$idCaja]);
}

function cerrarCaja($caja) {
    asegurarTablasCajas();
    $abierta = obtenerCajaAbiertaPorUsuario($caja->usuarioId);

    if (!$abierta) {
        return false;
    }

    $fechaCierre = date('Y-m-d H:i:s');

    // Primero actualizamos el estado de la caja a cerrada y establecemos la fecha de cierre
    $sentencia = "UPDATE cajas SET fecha_cierre = ?, usuario_cierre = ?, estado = 'cerrada' WHERE id = ?";
    $resultado = editar($sentencia, [$fechaCierre, (int)$caja->usuarioId, $abierta->id]);

    if (!$resultado) {
        return false;
    }

    // Ahora recalculamos los totales usando la fecha de cierre exacta que acabamos de establecer
    calcularTotalesCaja($abierta->id);

    // Obtenemos la caja con los totales recién calculados
    $cajaActualizada = obtenerCajaPorId($abierta->id);

    // Calculamos el monto final real/esperado
    $montoFinal = isset($caja->montoFinal) ? (float)$caja->montoFinal : ((float)$cajaActualizada->monto_inicial + (float)$cajaActualizada->total_efectivo - (float)$cajaActualizada->total_salidas_efectivo);

    // Guardamos el monto final definitivo en la base de datos
    editar("UPDATE cajas SET monto_final = ? WHERE id = ?", [$montoFinal, $abierta->id]);

    registrarLog('CAJA CERRADA', 'Caja #' . $abierta->id . ' cerrada con monto final de ' . $montoFinal);
    return obtenerCajaPorId($abierta->id);
}

function obtenerHistorialCajas($idUsuario = null) {
    asegurarTablasCajas();
    $sentencia = "SELECT c.*, COALESCE(u.usuario, 'NO ENCONTRADO') AS usuario_apertura_nombre
        FROM cajas c
        LEFT JOIN usuarios u ON u.id = c.usuario_apertura";
    $parametros = [];

    if ($idUsuario !== null && $idUsuario !== '') {
        $sentencia .= " WHERE c.usuario_apertura = ?";
        $parametros[] = (int)$idUsuario;
    }

    $sentencia .= " ORDER BY c.id DESC LIMIT 20";
    return selectPrepare($sentencia, $parametros);
}

function obtenerResumenCaja($idUsuario) {
    asegurarTablasCajas();
    $caja = obtenerCajaAbiertaPorUsuario($idUsuario);
    $gastos = [];
    $ventas = 0;

    if ($caja) {
        calcularTotalesCaja($caja->id);
        $caja = obtenerCajaPorId($caja->id);
        $gastos = obtenerGastosCaja($caja->id);
        $ventas = (float)$caja->total_ventas;
    }

    return [
        'caja' => $caja,
        'gastos' => $gastos,
        'ventas' => $ventas,
        'balanceEsperado' => $caja ? ((float)$caja->monto_inicial + (float)$caja->total_efectivo - (float)$caja->total_salidas_efectivo) : 0
    ];
}
