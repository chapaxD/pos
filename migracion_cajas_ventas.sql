-- Relación permanente venta -> caja y libro de movimientos de caja.
-- Ejecutar una vez en PostgreSQL antes de desplegar la versión nueva.

ALTER TABLE ventas ADD COLUMN IF NOT EXISTS caja_id INTEGER NULL;
ALTER TABLE ventas ADD COLUMN IF NOT EXISTS metodo_pago VARCHAR(20) NOT NULL DEFAULT 'efectivo';

CREATE TABLE IF NOT EXISTS caja_movimientos (
    id SERIAL PRIMARY KEY,
    caja_id INTEGER NOT NULL REFERENCES cajas(id),
    tipo VARCHAR(30) NOT NULL,
    naturaleza VARCHAR(10) NOT NULL CHECK (naturaleza IN ('ingreso', 'egreso')),
    monto NUMERIC(12,2) NOT NULL CHECK (monto >= 0),
    metodo_pago VARCHAR(20) NOT NULL DEFAULT 'efectivo',
    usuario_id INTEGER NOT NULL,
    referencia_tipo VARCHAR(30),
    referencia_id INTEGER,
    concepto VARCHAR(255) NOT NULL,
    observacion TEXT,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE cajas ADD COLUMN IF NOT EXISTS total_efectivo NUMERIC(12,2) NOT NULL DEFAULT 0;
ALTER TABLE cajas ADD COLUMN IF NOT EXISTS total_otros_medios NUMERIC(12,2) NOT NULL DEFAULT 0;
ALTER TABLE cajas ADD COLUMN IF NOT EXISTS total_salidas_efectivo NUMERIC(12,2) NOT NULL DEFAULT 0;

CREATE INDEX IF NOT EXISTS idx_ventas_caja_id ON ventas(caja_id);
CREATE INDEX IF NOT EXISTS idx_caja_movimientos_caja_id ON caja_movimientos(caja_id);

-- Las ventas previas no se asignan automáticamente: no existe evidencia fiable
-- para saber a qué caja física pertenecieron. Permanecen como historial.
