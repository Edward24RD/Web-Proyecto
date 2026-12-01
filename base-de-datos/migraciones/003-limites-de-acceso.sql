CREATE TABLE IF NOT EXISTS intentos_acceso (
    accion VARCHAR(16) NOT NULL,
    clave CHAR(64) NOT NULL,
    vence_en INT UNSIGNED NOT NULL,
    intentos SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (accion, clave, vence_en),
    INDEX (vence_en)
);
