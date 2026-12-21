-- Migracion 5: cuentas de las personas que usan el panel de Voltec Ergon.
CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    -- Nunca se guarda la contrasena: solo su hash (password_hash de PHP, bcrypt). 255 deja lugar a otros algoritmos.
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- La base impide dos cuentas con el mismo email, aunque fallara el control de PHP.
    UNIQUE KEY uq_usuarios_email (email)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
