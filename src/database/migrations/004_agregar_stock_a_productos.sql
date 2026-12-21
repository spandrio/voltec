-- Migracion 4: agrega a productos el stock (cantidad, nunca negativa por UNSIGNED) y si esta disponible (si/no).
ALTER TABLE productos
    ADD COLUMN stock INT UNSIGNED NOT NULL DEFAULT 0 AFTER precio;

ALTER TABLE productos
    ADD COLUMN disponible BOOLEAN NOT NULL DEFAULT TRUE AFTER stock;