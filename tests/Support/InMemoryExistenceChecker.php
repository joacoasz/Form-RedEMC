<?php

declare(strict_types=1);

use App\Persona\PersonaExistenceChecker;

final class InMemoryExistenceChecker implements PersonaExistenceChecker
{
    /**
     * @param list<string> $emails
     * @param list<string> $telefonos
     */
    public function __construct(
        private readonly array $emails = [],
        private readonly array $telefonos = [],
    ) {
    }

    public function emailExists(string $email): bool
    {
        return in_array($email, $this->emails, true);
    }

    public function telefonoExists(string $telefono): bool
    {
        return in_array($telefono, $this->telefonos, true);
    }
}
