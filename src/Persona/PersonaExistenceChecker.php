<?php

declare(strict_types=1);

namespace App\Persona;

interface PersonaExistenceChecker
{
    public function emailExists(string $email): bool;

    public function telefonoExists(string $telefono): bool;
}
