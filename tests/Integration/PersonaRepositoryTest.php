<?php

declare(strict_types=1);

use App\Persona\DuplicatePersonaException;

final class PersonaRepositoryTest extends DatabaseTestCase
{
    public function test_create_devuelve_la_persona_con_id_y_fecha(): void
    {
        $persona = $this->repository()->create('Ana', 'ana@test.uy', '097680102');

        self::assertIsInt($persona['id']);
        self::assertSame('Ana', $persona['nombre']);
        self::assertSame('ana@test.uy', $persona['email']);
        self::assertSame('097680102', $persona['telefono']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $persona['fecha_creacion']);
    }

    public function test_la_base_rechaza_email_duplicado_sin_distinguir_mayusculas(): void
    {
        $repository = $this->repository();
        $repository->create('Ana', 'ana@test.uy', null);

        $this->expectException(DuplicatePersonaException::class);
        $repository->create('Otra', 'ANA@test.uy', null);
    }

    public function test_la_base_rechaza_telefono_duplicado(): void
    {
        $repository = $this->repository();
        $repository->create('Ana', 'ana@test.uy', '097680102');

        $this->expectException(DuplicatePersonaException::class);
        $repository->create('Otra', 'otra@test.uy', '097680102');
    }

    public function test_permite_varias_personas_sin_telefono(): void
    {
        $repository = $this->repository();
        $repository->create('Ana', 'ana@test.uy', null);
        $repository->create('Luis', 'luis@test.uy', null);

        self::assertSame(2, $this->countPersonas());
    }

    public function test_exists_encuentra_email_sin_distinguir_mayusculas(): void
    {
        $repository = $this->repository();
        $repository->create('Ana', 'ana@test.uy', '097680102');

        self::assertTrue($repository->emailExists('ANA@TEST.UY'));
        self::assertFalse($repository->emailExists('otra@test.uy'));
        self::assertTrue($repository->telefonoExists('097680102'));
        self::assertFalse($repository->telefonoExists('099999999'));
    }
}
