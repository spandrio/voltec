-- Estado actual de cada una de las 3 tomas de un dispositivo.
-- encendida_deseada: lo que eligio el usuario en la web (prender / apagar).
-- rearme_pedido: el usuario apreto "Rearmar" despues de un corte; se borra
-- cuando el ESP32 recibe la orden.
CREATE TABLE tomas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dispositivo_id INT UNSIGNED NOT NULL,
    numero TINYINT UNSIGNED NOT NULL,
    nombre VARCHAR(60) NOT NULL,
    encendida_deseada TINYINT(1) NOT NULL DEFAULT 1,
    rearme_pedido TINYINT(1) NOT NULL DEFAULT 0,
    estado VARCHAR(20) NOT NULL DEFAULT 'SIN_DATOS',
    motivo VARCHAR(60) NULL,
    rele_encendido TINYINT(1) NOT NULL DEFAULT 0,
    voltaje DECIMAL(6,1) NULL,
    corriente DECIMAL(7,3) NULL,
    potencia DECIMAL(8,1) NULL,
    energia_kwh DECIMAL(12,3) NULL,
    frecuencia DECIMAL(4,1) NULL,
    factor_potencia DECIMAL(3,2) NULL,
    actualizado_en TIMESTAMP NULL,
    UNIQUE KEY uq_tomas_dispositivo_numero (dispositivo_id, numero),
    CONSTRAINT fk_tomas_dispositivo FOREIGN KEY (dispositivo_id) REFERENCES dispositivos (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
