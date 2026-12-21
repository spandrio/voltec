-- Cada caja Eco Smart Grid es un "dispositivo".
-- El codigo (6 letras) es el que aparece en el QR de la pantalla.
-- La clave la inventa el propio ESP32 la primera vez que se conecta
-- y se guarda hasheada: sirve para que nadie mande lecturas falsas.
CREATE TABLE dispositivos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo CHAR(6) NOT NULL,
    clave_hash VARCHAR(255) NOT NULL,
    -- NULL = caja sin duenio: muestra el QR. Al vincular se completa con el id del usuario.
    usuario_id INT UNSIGNED NULL,
    nombre VARCHAR(80) NOT NULL DEFAULT 'Mi Eco Smart Grid',
    -- Precio del kWh que pone el usuario en Ajustes; con eso se calculan los pesos.
    tarifa_kwh DECIMAL(10,2) NOT NULL DEFAULT 270.00,
    vinculado_en TIMESTAMP NULL,
    -- Hora del ultimo reporte: si pasaron mas de 30 s, el panel dice "Sin conexion".
    ultimo_contacto TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_dispositivos_codigo (codigo),
    -- Si se borra el usuario, la caja queda libre (no se borra).
    CONSTRAINT fk_dispositivos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
