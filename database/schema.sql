-- ============================================================================
-- schema.sql — Estructura de la base de datos (PostgreSQL 18).
--
-- Cómo ejecutarlo (como dueño de la base):
--   psql -U postgres -d mi_app -v ON_ERROR_STOP=1 -f database/schema.sql
--
-- Principios:
--   * Los datos se protegen EN LA BASE (NOT NULL, CHECK, UNIQUE), no solo en PHP.
--   * Índices solo donde hay consultas que los usan (cada índice cuesta al escribir).
--   * La aplicación se conecta con un usuario de privilegios MÍNIMOS.
-- ============================================================================

BEGIN;

-- ---------------------------------------------------------------------------
-- Tabla: tareas (ejemplo del kit)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tareas (
    -- IDENTITY es el estándar SQL moderno (preferido sobre SERIAL).
    id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    titulo         text        NOT NULL CHECK (char_length(titulo) BETWEEN 1 AND 120),
    completada     boolean     NOT NULL DEFAULT false,
    -- timestamptz guarda el instante exacto, sin líos de zonas horarias.
    creada_en      timestamptz NOT NULL DEFAULT now(),
    actualizada_en timestamptz NOT NULL DEFAULT now()
);

COMMENT ON TABLE tareas IS 'Lista de tareas de ejemplo del kit base';

-- Índice PARCIAL: solo indexa las tareas pendientes (más pequeño y rápido)
-- para la consulta típica "dame las pendientes más recientes".
CREATE INDEX IF NOT EXISTS tareas_pendientes_idx
    ON tareas (id DESC)
    WHERE NOT completada;

-- ---------------------------------------------------------------------------
-- Tabla: usuarios (lista para cuando agregues inicio de sesión)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email          text        NOT NULL CHECK (char_length(email) <= 254),
    -- El hash de password_hash() puede crecer: text sin límite corto.
    hash_clave     text        NOT NULL,
    nombre         text        NOT NULL CHECK (char_length(nombre) BETWEEN 1 AND 100),
    activo         boolean     NOT NULL DEFAULT true,
    creado_en      timestamptz NOT NULL DEFAULT now()
);

-- Email único sin importar mayúsculas: Ana@x.com = ana@x.com
CREATE UNIQUE INDEX IF NOT EXISTS usuarios_email_unico
    ON usuarios (lower(email));

COMMIT;

-- ============================================================================
-- USUARIO DE LA APLICACIÓN (privilegios mínimos)
-- Ejecuta este bloque UNA vez, cambiando la contraseña.
-- La app solo puede leer/escribir filas: no puede borrar tablas ni crear otras.
-- ============================================================================
-- CREATE ROLE app_web LOGIN PASSWORD 'cambia-esta-clave-larga';  -- usa SCRAM (MD5 está obsoleto en PG 18)
-- GRANT CONNECT ON DATABASE mi_app TO app_web;
-- GRANT USAGE ON SCHEMA public TO app_web;
-- GRANT SELECT, INSERT, UPDATE, DELETE ON tareas, usuarios TO app_web;
-- -- Corta cualquier consulta que tarde más de 5 s (defensa extra):
-- ALTER ROLE app_web SET statement_timeout = '5s';
