<?php

declare(strict_types=1);

use App\Http\PersonasController;
use App\Persona\PersonaService;
use App\Persona\PersonaValidator;
use PHPUnit\Framework\Attributes\DataProvider;

final class PersonasControllerTest extends DatabaseTestCase
{
    private PersonasController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $repository = $this->repository();
        $this->controller = new PersonasController(
            new PersonaService($repository, new PersonaValidator($repository))
        );
    }

    public function test_store_valido_devuelve_201_y_guarda(): void
    {
        $response = $this->controller->store([
            'nombre'   => ' José  Núñez ',
            'email'    => 'Jose@Mail.com',
            'telefono' => '097680102',
        ]);

        self::assertSame(201, $response->status);
        self::assertSame('Persona registrada correctamente.', $response->body['message']);
        self::assertSame('José Núñez', $response->body['data']['nombre']);
        self::assertSame('jose@mail.com', $response->body['data']['email']);
        self::assertSame(1, $this->countPersonas());
    }

    public function test_store_invalido_devuelve_422_y_no_guarda(): void
    {
        $response = $this->controller->store(['nombre' => '', 'email' => 'malo', 'telefono' => '123']);

        self::assertSame(422, $response->status);
        self::assertSame('Revisá los datos ingresados.', $response->body['message']);
        self::assertSame(['nombre', 'email', 'telefono'], array_keys($response->body['errors']));
        self::assertSame(0, $this->countPersonas());
    }

    public function test_store_rechaza_email_y_telefono_ya_registrados(): void
    {
        $this->controller->store(['nombre' => 'Ana', 'email' => 'ana@test.uy', 'telefono' => '097680102']);

        $response = $this->controller->store(['nombre' => 'Otra', 'email' => 'ANA@Test.uy', 'telefono' => '097680102']);

        self::assertSame(422, $response->status);
        self::assertSame(
            ['email' => 'Este email ya está registrado.', 'telefono' => 'Este teléfono ya está registrado.'],
            $response->body['errors']
        );
        self::assertSame(1, $this->countPersonas());
    }

    public function test_index_lista_de_a_8_con_los_mas_recientes_primero(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->controller->store(['nombre' => 'Persona', 'email' => "p{$i}@test.uy"]);
        }

        $page1 = $this->controller->index(['page' => '1']);
        $page2 = $this->controller->index(['page' => '2']);

        self::assertSame(200, $page1->status);
        self::assertSame(
            ['p10@test.uy', 'p9@test.uy', 'p8@test.uy', 'p7@test.uy', 'p6@test.uy', 'p5@test.uy', 'p4@test.uy', 'p3@test.uy'],
            array_column($page1->body['data'], 'email')
        );
        self::assertSame(['p2@test.uy', 'p1@test.uy'], array_column($page2->body['data'], 'email'));
        self::assertSame(['page' => 2, 'per_page' => 8, 'total' => 10, 'total_pages' => 2], $page2->body['meta']);
    }

    public function test_index_sin_parametro_devuelve_la_primera_pagina(): void
    {
        $response = $this->controller->index([]);

        self::assertSame(200, $response->status);
        self::assertSame(1, $response->body['meta']['page']);
    }

    #[DataProvider('paginasInvalidas')]
    public function test_index_rechaza_paginas_invalidas(mixed $page): void
    {
        $response = $this->controller->index(['page' => $page]);

        self::assertSame(422, $response->status);
        self::assertSame('El número de página no es válido.', $response->body['message']);
    }

    public static function paginasInvalidas(): iterable
    {
        yield 'cero'     => ['0'];
        yield 'negativa' => ['-1'];
        yield 'texto'    => ['abc'];
        yield 'decimal'  => ['1.5'];
        yield 'array'    => [['1']];
    }
}
