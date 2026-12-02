<?php

declare(strict_types=1);

final class ValidationException extends RuntimeException
{
    /**
     * @param array<string, string> $errors Mensaje de error por campo.
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Los datos ingresados no son válidos.');
    }
}
