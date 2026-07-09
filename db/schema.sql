-- =========================================================
-- Sistema de Gestión de Productos - esquema completo
-- Este archivo reemplaza/complementa a db/schema.sql
-- Incluye: productos (ya existente), usuarios (login propio)
-- y log (bitácora de eventos)
-- =========================================================

-- Tabla de productos (se deja IF NOT EXISTS para no romper
-- la tabla que ya tienes cargada con datos de ejemplo)
CREATE TABLE IF NOT EXISTS productos (
    id          SERIAL PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    descripcion TEXT,
    categoria   VARCHAR(50),
    precio      NUMERIC(12,2) NOT NULL DEFAULT 0,
    stock       INTEGER NOT NULL DEFAULT 0
);

-- Tabla de usuarios: autenticación propia.
-- La contraseña NUNCA se guarda en texto plano: se guarda el
-- hash generado con password_hash() (bcrypt) desde PHP.
CREATE TABLE IF NOT EXISTS usuarios (
    id               SERIAL PRIMARY KEY,
    nombre_usuario   VARCHAR(50)  NOT NULL UNIQUE,
    password_hash    VARCHAR(255) NOT NULL,
    nombre_completo  VARCHAR(120),
    rol              VARCHAR(20) NOT NULL DEFAULT 'cliente' CHECK (rol IN ('cliente', 'admin')),
    fecha_creacion   TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Si la tabla usuarios ya existía sin la columna rol, esto la agrega sin romper nada.
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS rol VARCHAR(20) NOT NULL DEFAULT 'cliente';

-- Tabla de log / bitácora: registra todos los eventos de la app.
CREATE TABLE IF NOT EXISTS log (
    id                SERIAL PRIMARY KEY,
    fecha_hora        TIMESTAMP NOT NULL DEFAULT NOW(),
    nombre_usuario    VARCHAR(50) NOT NULL,
    tipo              VARCHAR(50) NOT NULL,
    detalle           TEXT,
    ip_host_cliente   VARCHAR(45)
);

CREATE INDEX IF NOT EXISTS idx_log_fecha ON log (fecha_hora);
CREATE INDEX IF NOT EXISTS idx_log_usuario ON log (nombre_usuario);
