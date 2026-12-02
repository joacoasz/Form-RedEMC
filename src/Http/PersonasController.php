<?php

declare(strict_types=1);

namespace App\Http;

use App\Persona\PersonaService;
use App\Validation\ValidationException;

final class PersonasController
{
    public function __construct(private readonly PersonaService $service)
    {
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

        return new JsonResponse(200, $this->service->paginate($page));
    }

    /**
     * @param array<string, mixed> $input
     */
    public function store(array $input): JsonResponse
    {
        try {
            $persona = $this->service->register($input);
        } catch (ValidationException $exception) {
            return new JsonResponse(422, [
                'message' => 'Revisá los datos ingresados.',
                'errors'  => $exception->errors,
            ]);
        }

        return new JsonResponse(201, [
            'message' => 'Persona registrada correctamente.',
            'data'    => $persona,
        ]);
    }
}
