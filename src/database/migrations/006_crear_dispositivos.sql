-- Cada caja Eco Smart Grid es un "dispositivo".
-- El codigo (6 letras) es el que aparece en el QR de la pantalla.
-- La clave la inventa el propio ESP32 la primera vez que se conecta
-- y se guarda hasheada: sirve para que nadie mande lecturas falsas.
CREATE TABLE dispositivos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo CHAR(6) NOT NULL,
    clave_hash VARCHAR(255) NOT NULL,
    usuario_id INT UNSIGNED NULL,
    nombre VARCHAR(80) NOT NULL DEFAULT 'Mi Eco Smart Grid',
    tarifa_kwh DECIMAL(10,2) NOT NULL DEFAULT 270.00,
    vinculado_en TIMESTAMP NULL,
    ultimo_contacto TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_dispositivos_codigo (codigo),
    CONSTRAINT fk_dispositivos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
