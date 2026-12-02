<?php

declare(strict_types=1);

final class PersonasController
{
    private const PER_PAGE = 8;

    public function __construct(
        private readonly PersonaRepository $repository,
        private readonly PersonaValidator $validator,
    ) {
    }

    /**
     * @param array<string, mixed> $query
     */
    public function index(array $query): JsonResponse
    {
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($page === false) {
            return new JsonResponse(422, ['message' => 'El número de página no es válido.']);
        }

        $total = $this->repository->count();

        return new JsonResponse(200, [
            'data' => $this->repository->paginate($page, self::PER_PAGE),
            'meta' => [
                'page'        => $page,
                'per_page'    => self::PER_PAGE,
                'total'       => $total,
                'total_pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function store(array $input): JsonResponse
    {
        $result = $this->validator->validate($input);
        if (!$result->isValid()) {
            return $this->validationError($result);
        }

        try {
            $persona = $this->repository->create(
                $result->data['nombre'],
                $result->data['email'],
                $result->data['telefono']
            );
        } catch (PDOException $exception) {
            if (!PersonaRepository::isDuplicateKey($exception)) {
                throw $exception;
            }
            // Otra petición registró el mismo dato entre la validación y el INSERT:
            // al revalidar, el validador encuentra el duplicado y arma el mensaje.
            return $this->validationError($this->validator->validate($input));
        }

        return new JsonResponse(201, [
            'message' => 'Persona registrada correctamente.',
            'data'    => $persona,
        ]);
    }

    private function validationError(ValidationResult $result): JsonResponse
    {
        return new JsonResponse(422, [
            'message' => 'Revisá los datos ingresados.',
            'errors'  => $result->errors,
        ]);
    }
}
