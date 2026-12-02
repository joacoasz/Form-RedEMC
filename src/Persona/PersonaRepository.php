<?php

declare(strict_types=1);

namespace App\Persona;

use PDO;
use PDOException;

final class PersonaRepository implements PersonaExistenceChecker
{
    private const MYSQL_DUPLICATE_KEY = 1062;
    private const COLUMNS = 'id, nombre, email, telefono, fecha_creacion';

    public function __construct(private readonly PDO $db)
    {
    }

    public function emailExists(string $email): bool
    {
        return $this->exists('SELECT 1 FROM personas WHERE email = ? LIMIT 1', $email);
    }

    public function telefonoExists(string $telefono): bool
    {
        return $this->exists('SELECT 1 FROM personas WHERE telefono = ? LIMIT 1', $telefono);
    }

    /**
     * @return array<string, mixed> La persona creada, incluida su fecha de creación.
     * @throws DuplicatePersonaException Si el email o el teléfono ya existen.
     */
    public function create(string $nombre, string $email, ?string $telefono): array
    {
        $statement = $this->db->prepare(
            'INSERT INTO personas (nombre, email, telefono) VALUES (?, ?, ?)'
        );

        try {
            $statement->execute([$nombre, $email, $telefono]);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === self::MYSQL_DUPLICATE_KEY) {
                throw new DuplicatePersonaException('La persona ya está registrada.', 0, $exception);
            }
            throw $exception;
        }

        return $this->findById((int) $this->db->lastInsertId());
    }

    /**
     * @return array<string, mixed>
     */
    public function findById(int $id): array
    {
        $statement = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM personas WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetch();
    }

    /**
     * @return list<array<string, mixed>> Más recientes primero.
     */
    public function paginate(int $page, int $perPage): array
    {
        $statement = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM personas ORDER BY id DESC LIMIT ? OFFSET ?'
        );
        $statement->bindValue(1, $perPage, PDO::PARAM_INT);
        $statement->bindValue(2, ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM personas')->fetchColumn();
    }

    private function exists(string $sql, string $value): bool
    {
        $statement = $this->db->prepare($sql);
        $statement->execute([$value]);

        return $statement->fetchColumn() !== false;
    }
}
