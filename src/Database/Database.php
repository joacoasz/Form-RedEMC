<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

/**
 * Conexión PDO única a MySQL.
 *
 * Las credenciales se leen de variables de entorno con los mismos nombres que
 * Railway expone para su servicio MySQL (MYSQLHOST, MYSQLPORT, ...), así el
 * código es idéntico en local y en producción y no hay credenciales en el repo.
 */
final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                self::env('MYSQLHOST'),
                self::env('MYSQLPORT', '3306'),
                self::env('MYSQLDATABASE')
            );

            self::$connection = new PDO($dsn, self::env('MYSQLUSER'), self::env('MYSQLPASSWORD'), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Consultas preparadas reales en el servidor (no emuladas).
                PDO::ATTR_EMULATE_PREPARES   => false,
                // Uruguay está en UTC-3 todo el año: las fechas se guardan en hora local.
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '-03:00'",
            ]);
        }

        return self::$connection;
    }

    private static function env(string $name, ?string $default = null): string
    {
        $value = getenv($name);

        if ($value === false || $value === '') {
            if ($default === null) {
                throw new RuntimeException("Falta la variable de entorno {$name}");
            }
            return $default;
        }

        return $value;
    }
}
