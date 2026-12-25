-- ============================================================================
-- HALLAPP · SCRIPT COMPLETO DE BASE DE DATOS POSTGRESQL (NEON & PGADMIN)
-- Basado en: HallApp_SRS_v1.0, HallApp_Tecnologias_v1.0 y Plan 4 Semanas
-- Compatible con Neon Serverless Postgres y pgAdmin 4
-- ============================================================================

-- Extensión estándar para UUID (habilitada por defecto en Neon)
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- ============================================================================
-- 1. MÓDULO DE ROLES Y USUARIOS (SRS Sección 2.3)
-- Roles conceptuales:
--   1) persona_consultora
--   2) persona_publicadora
--   3) persona_reclamante
--   4) responsable_revision
-- ============================================================================

CREATE TABLE IF NOT EXISTS roles (
    id              SERIAL PRIMARY KEY,
    codigo          VARCHAR(40) NOT NULL UNIQUE,
    nombre          VARCHAR(80) NOT NULL,
    descripcion     TEXT NOT NULL,
    permisos_json   JSONB NOT NULL DEFAULT '{}'::jsonb,
    activo          BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_creacion  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS usuarios (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    rol_id          INTEGER NOT NULL REFERENCES roles(id) ON UPDATE CASCADE,
    nombre_completo VARCHAR(120) NOT NULL
        CONSTRAINT chk_usuarios_nombre_logico
        CHECK (nombre_completo ~ '^[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+(\s[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+)+$'),
    correo          VARCHAR(150) NOT NULL UNIQUE,
    telefono        VARCHAR(30),
    password_hash   VARCHAR(255), -- Opcional si se habilita autenticación
    activo          BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_creacion  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    fecha_actualizacion TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================================
-- 2. MÓDULO DE CATEGORÍAS (RF-03, RF-06, RF-10)
-- ============================================================================

CREATE TABLE IF NOT EXISTS categorias (
    id              VARCHAR(60) PRIMARY KEY,
    nombre          VARCHAR(100) NOT NULL UNIQUE,
    descripcion     VARCHAR(255),
    orden           INTEGER NOT NULL DEFAULT 0,
    activa          BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_creacion  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================================
-- 3. MÓDULO DE PUBLICACIONES (RF-01, RF-02, RF-05)
-- ============================================================================

CREATE TABLE IF NOT EXISTS publicaciones (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    usuario_id      UUID REFERENCES usuarios(id) ON DELETE SET NULL, -- NULL permitido en MVP sin login
    categoria_id    VARCHAR(60) NOT NULL REFERENCES categorias(id) ON UPDATE CASCADE,
    titulo          VARCHAR(120) NOT NULL CHECK (char_length(trim(titulo)) >= 3),
    descripcion     VARCHAR(1500) NOT NULL CHECK (char_length(trim(descripcion)) >= 10),
    tipo            VARCHAR(20) NOT NULL CHECK (tipo IN ('perdido', 'encontrado')),
    ciudad          VARCHAR(80),
    barrio          VARCHAR(100),
    ubicacion       VARCHAR(200),
    estado          VARCHAR(20) NOT NULL DEFAULT 'activa' CHECK (estado IN ('activa', 'reclamada', 'cerrada')),
    fecha_creacion  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    fecha_actualizacion TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================================
-- 4. MÓDULO DE IMÁGENES (RF-04, RNF-08)
-- ============================================================================

CREATE TABLE IF NOT EXISTS imagenes_publicacion (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    publicacion_id  UUID NOT NULL REFERENCES publicaciones(id) ON DELETE CASCADE,
    archivo_nombre  VARCHAR(255) NOT NULL,
    ruta_o_url      VARCHAR(600) NOT NULL,
    tipo_mime       VARCHAR(50) NOT NULL CHECK (tipo_mime IN ('image/jpeg', 'image/png', 'image/webp')),
    tamano_bytes    INTEGER NOT NULL CHECK (tamano_bytes > 0 AND tamano_bytes <= 10485760), -- Máx 10 MB
    es_principal    BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_subida    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================================
-- 5. MÓDULO DE RECLAMACIONES (RF-07, RF-08, RNF-03)
-- ============================================================================

CREATE TABLE IF NOT EXISTS reclamaciones (
    id                   UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    publicacion_id       UUID NOT NULL REFERENCES publicaciones(id) ON DELETE CASCADE,
    solicitante_usuario_id UUID REFERENCES usuarios(id) ON DELETE SET NULL,
    solicitante_nombre   VARCHAR(100) NOT NULL CHECK (char_length(trim(solicitante_nombre)) >= 2),
    solicitante_contacto VARCHAR(120) NOT NULL CHECK (char_length(trim(solicitante_contacto)) >= 5),
    mensaje              VARCHAR(1000) NOT NULL CHECK (char_length(trim(mensaje)) >= 10),
    estado               VARCHAR(20) NOT NULL DEFAULT 'pendiente' CHECK (estado IN ('pendiente', 'en_revision', 'aprobada', 'rechazada')),
    revisado_por_id      UUID REFERENCES usuarios(id) ON DELETE SET NULL,
    observacion_revision VARCHAR(500),
    fecha_creacion       TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    fecha_revision       TIMESTAMPTZ
);

-- ============================================================================
-- 6. MÓDULO DE ASISTENCIA IA (RF-09, RF-10, RF-11, RNF-09)
-- ============================================================================

CREATE TABLE IF NOT EXISTS sugerencias_ia (
    id                      UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    publicacion_id          UUID REFERENCES publicaciones(id) ON DELETE SET NULL,
    titulo_entrada          VARCHAR(120) NOT NULL,
    notas_entrada           VARCHAR(300),
    descripcion_sugerida    VARCHAR(1500) NOT NULL,
    categoria_sugerida_id   VARCHAR(60) REFERENCES categorias(id) ON UPDATE CASCADE,
    origen                  VARCHAR(20) NOT NULL DEFAULT 'ia' CHECK (origen IN ('ia', 'fallback')),
    aceptada_por_usuario    BOOLEAN NOT NULL DEFAULT FALSE,
    fecha_creacion          TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================================
-- 7. ÍNDICES DE RENDIMIENTO (RNF-01)
-- ============================================================================

CREATE INDEX IF NOT EXISTS idx_publicaciones_categoria ON publicaciones(categoria_id);
CREATE INDEX IF NOT EXISTS idx_publicaciones_tipo ON publicaciones(tipo);
CREATE INDEX IF NOT EXISTS idx_publicaciones_estado ON publicaciones(estado);
CREATE INDEX IF NOT EXISTS idx_publicaciones_ciudad ON publicaciones(ciudad);
CREATE INDEX IF NOT EXISTS idx_publicaciones_fecha ON publicaciones(fecha_creacion DESC);
CREATE INDEX IF NOT EXISTS idx_imagenes_publicacion ON imagenes_publicacion(publicacion_id);
CREATE INDEX IF NOT EXISTS idx_reclamaciones_publicacion ON reclamaciones(publicacion_id);
CREATE INDEX IF NOT EXISTS idx_reclamaciones_estado ON reclamaciones(estado);

-- Hilo de chat multi-mensaje para reclamaciones (Bandeja privada)
CREATE TABLE IF NOT EXISTS mensajes_reclamacion (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    reclamacion_id  UUID NOT NULL REFERENCES reclamaciones(id) ON DELETE CASCADE,
    emisor_id       UUID REFERENCES usuarios(id) ON DELETE SET NULL,
    emisor_nombre   VARCHAR(120) NOT NULL,
    mensaje         VARCHAR(1000) NOT NULL CHECK (char_length(trim(mensaje)) >= 1),
    fecha_envio     TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_mensajes_reclamacion_rec ON mensajes_reclamacion(reclamacion_id, fecha_envio ASC);

-- ============================================================================
-- 8. TRIGGERS DE AUDITORÍA Y REGLAS DE NEGOCIO
-- ============================================================================

CREATE OR REPLACE FUNCTION fn_actualizar_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.fecha_actualizacion = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_usuarios_updated ON usuarios;
CREATE TRIGGER trg_usuarios_updated
    BEFORE UPDATE ON usuarios
    FOR EACH ROW EXECUTE FUNCTION fn_actualizar_timestamp();

DROP TRIGGER IF EXISTS trg_publicaciones_updated ON publicaciones;
CREATE TRIGGER trg_publicaciones_updated
    BEFORE UPDATE ON publicaciones
    FOR EACH ROW EXECUTE FUNCTION fn_actualizar_timestamp();

-- Cuando una reclamación pasa a 'aprobada', la publicación pasa a 'reclamada'
CREATE OR REPLACE FUNCTION fn_marcar_publicacion_reclamada()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.estado = 'aprobada' AND (OLD.estado IS DISTINCT FROM 'aprobada') THEN
        UPDATE publicaciones
        SET estado = 'reclamada'
        WHERE id = NEW.publicacion_id;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_reclamacion_aprobada ON reclamaciones;
CREATE TRIGGER trg_reclamacion_aprobada
    AFTER UPDATE OF estado ON reclamaciones
    FOR EACH ROW EXECUTE FUNCTION fn_marcar_publicacion_reclamada();

-- Evita que el mismo dueño de una publicación presente una reclamación sobre ella
CREATE OR REPLACE FUNCTION fn_evitar_autoreclamacion()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.solicitante_usuario_id IS NOT NULL AND EXISTS (
        SELECT 1 FROM publicaciones
        WHERE id = NEW.publicacion_id AND usuario_id = NEW.solicitante_usuario_id
    ) THEN
        RAISE EXCEPTION 'No puedes presentar una reclamación sobre tu propia publicación.';
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_evitar_autoreclamacion ON reclamaciones;
CREATE TRIGGER trg_evitar_autoreclamacion
    BEFORE INSERT ON reclamaciones
    FOR EACH ROW EXECUTE FUNCTION fn_evitar_autoreclamacion();

-- ============================================================================
-- 9. VISTAS PARA CONSULTA RÁPIDA EN PGADMIN
-- ============================================================================

CREATE OR REPLACE VIEW vw_publicaciones_detalle AS
SELECT
    p.id,
    p.titulo,
    p.descripcion,
    p.tipo,
    p.estado,
    p.ciudad,
    p.barrio,
    p.ubicacion,
    c.id AS categoria_id,
    c.nombre AS categoria_nombre,
    i.ruta_o_url AS imagen_principal,
    COALESCE(u.nombre_completo, 'Anónimo / Invitado') AS publicador,
    p.fecha_creacion
FROM publicaciones p
JOIN categorias c ON c.id = p.categoria_id
LEFT JOIN imagenes_publicacion i ON i.publicacion_id = p.id AND i.es_principal = TRUE
LEFT JOIN usuarios u ON u.id = p.usuario_id
ORDER BY p.fecha_creacion DESC;

CREATE OR REPLACE VIEW vw_reclamaciones_gestion AS
SELECT
    r.id AS reclamacion_id,
    r.estado AS estado_reclamacion,
    p.id AS publicacion_id,
    p.titulo AS objeto_publicado,
    p.tipo AS tipo_publicacion,
    r.solicitante_nombre,
    r.solicitante_contacto,
    r.mensaje,
    COALESCE(rev.nombre_completo, 'Sin asignar') AS revisor,
    r.fecha_creacion,
    r.fecha_revision
FROM reclamaciones r
JOIN publicaciones p ON p.id = r.publicacion_id
LEFT JOIN usuarios rev ON rev.id = r.revisado_por_id
ORDER BY r.fecha_creacion DESC;

-- ============================================================================
-- 10. DATOS INICIALES (SEED)
-- ============================================================================

INSERT INTO roles (codigo, nombre, descripcion, permisos_json) VALUES
('persona_consultora', 'Persona Consultora', 'Consulta el listado, detalle, búsqueda y filtros por categoría.', '{"consultar": true, "buscar": true, "filtrar": true}'),
('persona_publicadora', 'Persona Publicadora', 'Registra publicaciones de objetos perdidos/encontrados y asocia imágenes.', '{"publicar": true, "subir_imagen": true, "usar_ia": true}'),
('persona_reclamante', 'Persona Reclamante', 'Presenta reclamaciones vinculadas a una publicación existente.', '{"reclamar": true}'),
('responsable_revision', 'Responsable de Revisión', 'Consulta, revisa, aprueba o rechaza reclamaciones recibidas.', '{"ver_reclamaciones": true, "aprobar_reclamacion": true, "rechazar_reclamacion": true}')
ON CONFLICT (codigo) DO NOTHING;

INSERT INTO usuarios (rol_id, nombre_completo, correo, telefono)
SELECT r.id, 'Coordinador Bienestar SENA', 'revision@hallapp.local', '3001112233'
FROM roles r WHERE r.codigo = 'responsable_revision'
ON CONFLICT (correo) DO NOTHING;

INSERT INTO usuarios (rol_id, nombre_completo, correo, telefono)
SELECT r.id, 'Aprendiz Publicador Demo', 'publicador@hallapp.local', '3004445566'
FROM roles r WHERE r.codigo = 'persona_publicadora'
ON CONFLICT (correo) DO NOTHING;

INSERT INTO categorias (id, nombre, descripcion, orden) VALUES
('documentos', 'Documentos e Identificación', 'Cédulas, carnés, tarjetas, pasaportes y documentos.', 1),
('electronica', 'Electrónica', 'Celulares, cargadores, audífonos, portátiles y memorias USB.', 2),
('llaves', 'Llaves y Controles', 'Llaveros, llaves de vivienda, vehículo o candados.', 3),
('billeteras_bolsos', 'Billeteras, Mochilas y Bolsos', 'Billeteras, morrales, maletines y cartucheras.', 4),
('ropa_accesorios', 'Ropa y Accesorios', 'Chaquetas, gorras, gafas, relojes y termos.', 5),
('otros', 'Otros Objetos', 'Libros, útiles y objetos no incluidos en otras categorías.', 6)
ON CONFLICT (id) DO NOTHING;

INSERT INTO publicaciones (categoria_id, titulo, descripcion, tipo, ubicacion, estado)
SELECT 'documentos', 'Carné estudiantil SENA y tarjeta de transporte', 'Encontrado cerca de la entrada principal en horas de la mañana. Está en buen estado dentro de un portacarné transparente.', 'encontrado', 'Portería principal · Bloque A', 'activa'
WHERE NOT EXISTS (SELECT 1 FROM publicaciones WHERE titulo = 'Carné estudiantil SENA y tarjeta de transporte');

INSERT INTO publicaciones (categoria_id, titulo, descripcion, tipo, ubicacion, estado)
SELECT 'electronica', 'Audífonos inalámbricos negros en estuche', 'Se extraviaron ayer en la tarde en la sala de sistemas 2. El estuche tiene una pequeña calcomanía azul.', 'perdido', 'Sala de sistemas 2', 'activa'
WHERE NOT EXISTS (SELECT 1 FROM publicaciones WHERE titulo = 'Audífonos inalámbricos negros en estuche');

INSERT INTO publicaciones (categoria_id, titulo, descripcion, tipo, ubicacion, estado)
SELECT 'llaves', 'Llavero metálico con 3 llaves y cinta verde', 'Hallado sobre una mesa de la cafetería central. Incluye llave de candado pequeño.', 'encontrado', 'Cafetería central', 'activa'
WHERE NOT EXISTS (SELECT 1 FROM publicaciones WHERE titulo = 'Llavero metálico con 3 llaves y cinta verde');

-- ============================================================================
-- CONSULTAS DE VERIFICACIÓN PARA PGADMIN
-- ============================================================================
-- SELECT * FROM roles;
-- SELECT * FROM categorias ORDER BY orden;
-- SELECT * FROM vw_publicaciones_detalle;
-- SELECT * FROM vw_reclamaciones_gestion;
