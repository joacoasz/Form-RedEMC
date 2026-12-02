CREATE TABLE IF NOT EXISTS personas (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nombre         VARCHAR(100)  NOT NULL,
    email          VARCHAR(254)  NOT NULL,
    telefono       CHAR(9)       NULL,
    fecha_creacion DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- La collation *_ci no distingue mayúsculas, así que el índice único
    -- también impide "Juan@Mail.com" y "juan@mail.com" a nivel de base.
    UNIQUE KEY uq_personas_email (email),
    -- Un índice UNIQUE admite varios NULL: el teléfono sigue siendo opcional.
    UNIQUE KEY uq_personas_telefono (telefono)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
