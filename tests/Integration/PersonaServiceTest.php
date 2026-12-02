<?php

declare(strict_types=1);

use App\Persona\PersonaExistenceChecker;
use App\Persona\PersonaRepository;
use App\Persona\PersonaService;
use App\Persona\PersonaValidator;
use App\Validation\ValidationException;

final class PersonaServiceTest extends DatabaseTestCase
{
    /**
     * Simula dos envíos simultáneos: la primera validación no ve el email
     * (todavía no estaba guardado) pero el INSERT choca con el índice único.
     */
    public function test_envio_simultaneo_con_mismo_email_devuelve_error_de_validacion(): void
    {
        $repository = $this->repository();
        $repository->create('Ana', 'ana@test.uy', null);

        $staleChecker = new class ($repository) implements PersonaExistenceChecker {
            private int $emailChecks = 0;

            public function __construct(private readonly PersonaRepository $repository)
            {
            }

            public function emailExists(string $email): bool
            {
                return $this->emailChecks++ > 0 && $this->repository->emailExists($email);
            }

            public function telefonoExists(string $telefono): bool
            {
                return $this->repository->telefonoExists($telefono);
            }
        };
        $service = new PersonaService($repository, new PersonaValidator($staleChecker));

        try {
            $service->register(['nombre' => 'Otra', 'email' => 'ana@test.uy']);
            self::fail('Se esperaba ValidationException.');
        } catch (ValidationException $exception) {
            self::assertSame(['email' => 'Este email ya está registrado.'], $exception->errors);
        }

        self::assertSame(1, $this->countPersonas());
    }

    public function test_paginate_informa_total_de_paginas(): void
    {
        $repository = $this->repository();
        for ($i = 1; $i <= 17; $i++) {
            $repository->create('Persona', "p{$i}@test.uy", null);
        }
        $service = new PersonaService($repository, new PersonaValidator($repository));

        $meta = $service->paginate(1)['meta'];

        self::assertSame(['page' => 1, 'per_page' => 8, 'total' => 17, 'total_pages' => 3], $meta);
    }

    public function test_paginate_sin_registros_devuelve_una_pagina_vacia(): void
    {
        $service = new PersonaService($this->repository(), new PersonaValidator($this->repository()));

        $result = $service->paginate(1);

        self::assertSame([], $result['data']);
        self::assertSame(1, $result['meta']['total_pages']);
    }
}
