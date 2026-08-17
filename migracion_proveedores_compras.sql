-- =====================================================
-- MIGRACIÓN: MÓDULO DE PROVEEDORES Y COMPRAS
-- =====================================================
-- Ejecutar esto en la base de datos PostgreSQL
-- =====================================================

BEGIN;

-- =====================================================
-- 1. TABLA PROVEEDORES
-- =====================================================
CREATE TABLE IF NOT EXISTS public.proveedores (
    id bigserial NOT NULL,
    nombre character varying(255) COLLATE pg_catalog."default" NOT NULL,
    contacto character varying(255) COLLATE pg_catalog."default" DEFAULT ''::character varying,
    telefono character varying(50) COLLATE pg_catalog."default" DEFAULT ''::character varying,
    email character varying(255) COLLATE pg_catalog."default" DEFAULT ''::character varying,
    direccion text COLLATE pg_catalog."default" DEFAULT ''::text,
    fecha_registro timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_proveedores PRIMARY KEY (id)
);

-- =====================================================
-- 2. TABLA COMPRAS
-- =====================================================
CREATE TABLE IF NOT EXISTS public.compras (
    id bigserial NOT NULL,
    fecha timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total numeric(12, 2) NOT NULL DEFAULT 0,
    idproveedor bigint NOT NULL,
    idusuario bigint NOT NULL,
    observacion text COLLATE pg_catalog."default",
    CONSTRAINT pk_compras PRIMARY KEY (id)
);

-- =====================================================
-- 3. TABLA DETALLE DE COMPRAS
-- =====================================================
CREATE TABLE IF NOT EXISTS public.detalle_compras (
    id bigserial NOT NULL,
    cantidad numeric(10, 2) NOT NULL,
    precio_compra numeric(10, 2) NOT NULL,
    idproducto bigint NOT NULL,
    idcompra bigint NOT NULL,
    CONSTRAINT pk_detalle_compras PRIMARY KEY (id)
);

-- =====================================================
-- 4. FOREIGN KEYS
-- =====================================================
ALTER TABLE IF EXISTS public.compras
    ADD CONSTRAINT fk_compras_proveedores 
    FOREIGN KEY (idproveedor) 
    REFERENCES public.proveedores (id) 
    MATCH SIMPLE
    ON UPDATE NO ACTION 
    ON DELETE RESTRICT;

ALTER TABLE IF EXISTS public.compras
    ADD CONSTRAINT fk_compras_usuarios 
    FOREIGN KEY (idusuario) 
    REFERENCES public.usuarios (id) 
    MATCH SIMPLE
    ON UPDATE NO ACTION 
    ON DELETE RESTRICT;

ALTER TABLE IF EXISTS public.detalle_compras
    ADD CONSTRAINT fk_detalle_compras_compras 
    FOREIGN KEY (idcompra) 
    REFERENCES public.compras (id) 
    MATCH SIMPLE
    ON UPDATE NO ACTION 
    ON DELETE CASCADE;

ALTER TABLE IF EXISTS public.detalle_compras
    ADD CONSTRAINT fk_detalle_compras_productos 
    FOREIGN KEY (idproducto) 
    REFERENCES public.productos (id) 
    MATCH SIMPLE
    ON UPDATE NO ACTION 
    ON DELETE RESTRICT;

-- =====================================================
-- 5. ÍNDICES PARA RENDIMIENTO
-- =====================================================
CREATE INDEX IF NOT EXISTS idx_compras_fecha ON public.compras (fecha DESC);
CREATE INDEX IF NOT EXISTS idx_compras_proveedor ON public.compras (idproveedor);
CREATE INDEX IF NOT EXISTS idx_detalle_compras_compra ON public.detalle_compras (idcompra);
CREATE INDEX IF NOT EXISTS idx_proveedores_nombre ON public.proveedores (nombre);

END;