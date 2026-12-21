-- Historial: una fila por toma cada 30 segundos (como maximo).
-- Con energia_kwh (el contador del PZEM) se calcula el consumo de hoy y del mes.
CREATE TABLE lecturas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dispositivo_id INT UNSIGNED NOT NULL,
    numero_toma TINYINT UNSIGNED NOT NULL,
    voltaje DECIMAL(6,1) NOT NULL,
    corriente DECIMAL(7,3) NOT NULL,
    potencia DECIMAL(8,1) NOT NULL,
    energia_kwh DECIMAL(12,3) NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- Indice compuesto: "hoy", "este mes" y el grafico buscan por caja, toma y rango de fechas.
    KEY idx_lecturas_toma_fecha (dispositivo_id, numero_toma, creado_en),
    -- Si se borra la caja, se borra su historial.
    CONSTRAINT fk_lecturas_dispositivo FOREIGN KEY (dispositivo_id) REFERENCES dispositivos (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
