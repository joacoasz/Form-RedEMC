<?php

declare(strict_types=1);

/*
 * Aplica database/schema.sql sobre la base configurada. Corre en cada arranque
 * del contenedor, antes de Apache: como el esquema usa CREATE TABLE IF NOT EXISTS,
 * ejecutarlo de nuevo no modifica nada.
 */

use App\Database\Database;

require __DIR__ . '/../src/bootstrap.php';

// Al desplegar, la base puede tardar unos segundos más que la app en aceptar conexiones.
const MAX_ATTEMPTS = 30;
const RETRY_SECONDS = 2;

$schema = (string) file_get_contents(__DIR__ . '/../database/schema.sql');

for ($attempt = 1; ; $attempt++) {
    try {
        Database::connection()->exec($schema);
        fwrite(STDOUT, "Migración: esquema aplicado.\n");
        exit(0);
    } catch (PDOException $exception) {
        if ($attempt >= MAX_ATTEMPTS) {
            fwrite(STDERR, "Migración: la base no respondió tras " . MAX_ATTEMPTS . " intentos. {$exception->getMessage()}\n");
            exit(1);
        }
        fwrite(STDERR, "Migración: base no disponible (intento {$attempt}/" . MAX_ATTEMPTS . "), reintentando en " . RETRY_SECONDS . " s...\n");
        sleep(RETRY_SECONDS);
    }
}
