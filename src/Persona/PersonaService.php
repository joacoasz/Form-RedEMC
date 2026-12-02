<?php

declare(strict_types=1);

namespace App\Persona;

use App\Validation\ValidationException;

final class PersonaService
{
    private const PER_PAGE = 8;

    public function __construct(
        private readonly PersonaRepository $repository,
        private readonly PersonaValidator $validator,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed> La persona creada.
     * @throws ValidationException
     */
    public function register(array $input): array
    {
        $result = $this->validator->validate($input);
        if (!$result->isValid()) {
            throw new ValidationException($result->errors);
        }

        try {
            return $this->repository->create(
                $result->data['nombre'],
                $result->data['email'],
                $result->data['telefono']
            );
        } catch (DuplicatePersonaException $exception) {
            // Otra petición registró el mismo dato entre la validación y el INSERT:
            // al revalidar, el validador encuentra el duplicado y arma el mensaje.
            $retry = $this->validator->validate($input);
            if ($retry->isValid()) {
                throw $exception;
            }
            throw new ValidationException($retry->errors);
        }
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, int>}
     */
    public function paginate(int $page): array
    {
        $total = $this->repository->count();

        return [
            'data' => $this->repository->paginate($page, self::PER_PAGE),
            'meta' => [
                'page'        => $page,
                'per_page'    => self::PER_PAGE,
                'total'       => $total,
                'total_pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            ],
        ];
    }
}
