<?php

declare(strict_types=1);

use App\Database\Database;
use App\Persona\PersonaRepository;
use PHPUnit\Framework\TestCase;

/**
 * Base para tests contra MySQL real. Crea la base de prueba y la tabla si no
 * existen, y vacía la tabla antes de cada test.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected static PDO $db;

    public static function setUpBeforeClass(): void
    {
        $name = (string) getenv('MYSQLDATABASE');

        // Protección: estos tests vacían la tabla, nunca deben correr sobre la base de desarrollo o producción.
        if (preg_match('/^\w+_test$/', $name) !== 1) {
            throw new RuntimeException("Los tests de integración requieren una base terminada en _test (actual: '{$name}').");
        }

        $server = new PDO(
            sprintf('mysql:host=%s;port=%s;charset=utf8mb4', getenv('MYSQLHOST'), getenv('MYSQLPORT') ?: '3306'),
            (string) getenv('MYSQLUSER'),
            (string) getenv('MYSQLPASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $server->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        self::$db = Database::connection();
        self::$db->exec((string) file_get_contents(__DIR__ . '/../../database/schema.sql'));
    }

    protected function setUp(): void
    {
        self::$db->exec('TRUNCATE TABLE personas');
    }

    protected function repository(): PersonaRepository
    {
        return new PersonaRepository(self::$db);
    }

    protected function countPersonas(): int
    {
        return (int) self::$db->query('SELECT COUNT(*) FROM personas')->fetchColumn();
    }
}
