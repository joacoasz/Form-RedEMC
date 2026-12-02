<?php

declare(strict_types=1);

interface PersonaExistenceChecker
{
    public function emailExists(string $email): bool;

    public function telefonoExists(string $telefono): bool;
}
