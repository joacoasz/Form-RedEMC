<?php

declare(strict_types=1);

namespace App\Validation;

final readonly class ValidationResult
{
    /**
     * @param array<string, mixed>  $data   Datos normalizados, listos para guardar.
     * @param array<string, string> $errors Mensaje de error por campo.
     */
    public function __construct(
        public array $data,
        public array $errors,
    ) {
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}
