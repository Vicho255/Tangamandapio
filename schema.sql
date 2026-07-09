-- =====================================================
-- 1. TABLA usuarios
-- =====================================================
CREATE TABLE usuarios (
    id_usuario SERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    contrasena_hash VARCHAR(255) NOT NULL,  -- BCrypt
    fecha_registro TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    ultimo_acceso TIMESTAMP WITH TIME ZONE,
    activo BOOLEAN DEFAULT TRUE
);

-- =====================================================
-- 2. TABLA categorias (personalizables por usuario)
-- =====================================================
CREATE TABLE categorias (
    id_categoria SERIAL PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL,
    descripcion TEXT,
    color_hex CHAR(7) DEFAULT '#808080',
    id_usuario INTEGER NOT NULL REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    UNIQUE (nombre, id_usuario)  -- Cada usuario solo puede tener una categoría con el mismo nombre
);

-- =====================================================
-- 3. TABLA tareas (CRUD principal)
-- =====================================================
CREATE TABLE tareas (
    id_tarea SERIAL PRIMARY KEY,
    titulo VARCHAR(200) NOT NULL,
    descripcion TEXT,
    fecha_vencimiento DATE,
    estado VARCHAR(20) DEFAULT 'pendiente' CHECK (estado IN ('pendiente', 'completada', 'cancelada')),
    prioridad INTEGER DEFAULT 2 CHECK (prioridad BETWEEN 1 AND 5), -- 5 = máxima
    id_usuario INTEGER NOT NULL REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    id_categoria INTEGER REFERENCES categorias(id_categoria) ON DELETE SET NULL,
    fecha_creacion TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    fecha_actualizacion TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- =====================================================
-- 4. TABLA recordatorios (notificaciones programadas)
-- =====================================================
CREATE TABLE recordatorios (
    id_recordatorio SERIAL PRIMARY KEY,
    id_tarea INTEGER NOT NULL REFERENCES tareas(id_tarea) ON DELETE CASCADE,
    fecha_hora TIMESTAMP WITH TIME ZONE NOT NULL,
    mensaje TEXT,
    tipo VARCHAR(30) DEFAULT 'email' CHECK (tipo IN ('email', 'push', 'sms')),
    enviado BOOLEAN DEFAULT FALSE,
    fecha_creacion TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Tabla de logs (registro de actividad)
CREATE TABLE logs (
    id_log SERIAL PRIMARY KEY,
    id_usuario INTEGER NOT NULL REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    accion VARCHAR(50) NOT NULL,          -- 'crear', 'editar', 'eliminar', 'cambiar_estado'
    tabla_afectada VARCHAR(50) NOT NULL,  -- 'tareas', 'categorias', 'recordatorios'
    id_registro INTEGER,                  -- ID del registro afectado
    descripcion TEXT,
    fecha TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_logs_usuario ON logs (id_usuario);
CREATE INDEX idx_logs_fecha ON logs (fecha DESC);

-- =====================================================
-- Índices para mejorar rendimiento
-- =====================================================
CREATE INDEX idx_tareas_usuario_estado ON tareas (id_usuario, estado);
CREATE INDEX idx_tareas_fecha_vencimiento ON tareas (fecha_vencimiento);
CREATE INDEX idx_recordatorios_fecha_envio ON recordatorios (fecha_hora) WHERE enviado = FALSE;
CREATE INDEX idx_categorias_usuario ON categorias (id_usuario);

-- =====================================================
-- Trigger para actualizar fecha_actualizacion en tareas
-- =====================================================
CREATE OR REPLACE FUNCTION actualizar_fecha_actualizacion()
RETURNS TRIGGER AS $$
BEGIN
    NEW.fecha_actualizacion = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_actualizar_tarea
BEFORE UPDATE ON tareas
FOR EACH ROW
EXECUTE FUNCTION actualizar_fecha_actualizacion();