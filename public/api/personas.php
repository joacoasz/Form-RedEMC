<?php

declare(strict_types=1);

use App\Database\Database;
use App\Http\JsonResponse;
use App\Http\PersonasController;
use App\Persona\PersonaRepository;
use App\Persona\PersonaService;
use App\Persona\PersonaValidator;

require __DIR__ . '/../../src/bootstrap.php';

try {
    $repository = new PersonaRepository(Database::connection());
    $controller = new PersonasController(
        new PersonaService($repository, new PersonaValidator($repository))
    );

    $response = match ($_SERVER['REQUEST_METHOD']) {
        'GET'   => $controller->index($_GET),
        'POST'  => $controller->store($_POST),
        default => new JsonResponse(405, ['message' => 'Método no permitido.'], ['Allow' => 'GET, POST']),
    };
} catch (Throwable $exception) {
    error_log((string) $exception);
    $response = new JsonResponse(500, ['message' => 'Ocurrió un error inesperado. Intentá nuevamente en unos minutos.']);
}

$response->send();
