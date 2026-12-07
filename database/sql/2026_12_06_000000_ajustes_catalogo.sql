-- Ejecutar una vez en la base de datos de producción, después de respaldarla.
CREATE TABLE IF NOT EXISTS ajustes_catalogo (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    solo_con_imagen TINYINT(1) NOT NULL DEFAULT 0
);
