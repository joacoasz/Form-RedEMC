<?php

declare(strict_types=1);

namespace App\Persona;

use App\Validation\ValidationResult;

final class PersonaValidator
{
    private const NOMBRE_MAX = 100;
    private const EMAIL_MAX = 254;

    private const NOMBRE_REGEX = '/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+( [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/u';
    private const EMAIL_REGEX = '/^[A-Za-z0-9_%+-]+(\.[A-Za-z0-9_%+-]+)*@([A-Za-z0-9]([A-Za-z0-9-]*[A-Za-z0-9])?\.)+[A-Za-z]{2,}$/';
    private const TELEFONO_REGEX = '/^09[0-9]{7}$/';

    public function __construct(private readonly PersonaExistenceChecker $existenceChecker)
    {
    }

    /**
     * @param array<string, mixed> $input
     */
    public function validate(array $input): ValidationResult
    {
        $nombre = $this->normalizeSpaces($this->stringField($input, 'nombre'));
        $email = mb_strtolower(trim($this->stringField($input, 'email')));
        $telefono = trim($this->stringField($input, 'telefono'));

        $errors = array_filter([
            'nombre'   => $this->nombreError($nombre),
            'email'    => $this->emailError($email),
            'telefono' => $this->telefonoError($telefono),
        ]);

        return new ValidationResult(
            [
                'nombre'   => $nombre,
                'email'    => $email,
                'telefono' => $telefono === '' ? null : $telefono,
            ],
            $errors
        );
    }

    private function nombreError(string $nombre): ?string
    {
        if ($nombre === '') {
            return 'Ingresá tu nombre.';
        }
        if (mb_strlen($nombre) > self::NOMBRE_MAX) {
            return 'El nombre no puede superar los ' . self::NOMBRE_MAX . ' caracteres.';
        }
        if (preg_match(self::NOMBRE_REGEX, $nombre) !== 1) {
            return 'El nombre solo puede contener letras y espacios.';
        }

        return null;
    }

    private function emailError(string $email): ?string
    {
        if ($email === '') {
            return 'Ingresá tu email.';
        }
        if (strlen($email) > self::EMAIL_MAX || preg_match(self::EMAIL_REGEX, $email) !== 1) {
            return 'Ingresá un email válido, por ejemplo nombre@dominio.com.';
        }
        if ($this->existenceChecker->emailExists($email)) {
            return 'Este email ya está registrado.';
        }

        return null;
    }

    private function telefonoError(string $telefono): ?string
    {
        if ($telefono === '') {
            return null;
        }
        if (preg_match(self::TELEFONO_REGEX, $telefono) !== 1) {
            return $this->telefonoFormatError($telefono);
        }
        if ($this->existenceChecker->telefonoExists($telefono)) {
            return 'Este teléfono ya está registrado.';
        }

        return null;
    }

    private function telefonoFormatError(string $telefono): string
    {
        return match (true) {
            str_starts_with($telefono, '+') || str_starts_with($telefono, '598')
                => 'Ingresá el celular sin el código de país (+598), por ejemplo 097680102.',
            preg_match('/[\s-]/', $telefono) === 1
                => 'Ingresá el celular sin espacios ni guiones, por ejemplo 097680102.',
            preg_match('/^[0-9]+$/', $telefono) !== 1
                => 'El celular solo puede contener números.',
            strlen($telefono) !== 9
                => 'El celular debe tener exactamente 9 dígitos.',
            default
                => 'El celular debe empezar con 09.',
        };
    }

    /**
     * Un campo que no llega como texto (por ejemplo nombre[]=x) se trata como vacío.
     *
     * @param array<string, mixed> $input
     */
    private function stringField(array $input, string $key): string
    {
        $value = $input[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    private function normalizeSpaces(string $value): string
    {
        return preg_replace('/\s+/u', ' ', trim($value)) ?? $value;
    }
}
