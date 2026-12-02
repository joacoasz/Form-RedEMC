<?php

declare(strict_types=1);

use App\Persona\PersonaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PersonaValidatorTest extends TestCase
{
    private const VALID = ['nombre' => 'Ana', 'email' => 'ana@test.uy', 'telefono' => ''];

    public function test_datos_validos_se_normalizan(): void
    {
        $result = $this->validator()->validate([
            'nombre'   => "  José   María\tNúñez ",
            'email'    => '  Jose@Mail.COM ',
            'telefono' => ' 097680102 ',
        ]);

        self::assertTrue($result->isValid());
        self::assertSame(
            ['nombre' => 'José María Núñez', 'email' => 'jose@mail.com', 'telefono' => '097680102'],
            $result->data
        );
    }

    public function test_telefono_vacio_se_guarda_como_null(): void
    {
        $result = $this->validator()->validate(self::VALID);

        self::assertTrue($result->isValid());
        self::assertNull($result->data['telefono']);
    }

    public function test_reporta_todos_los_errores_a_la_vez(): void
    {
        $result = $this->validator()->validate(['nombre' => '', 'email' => '', 'telefono' => '123']);

        self::assertSame(['nombre', 'email', 'telefono'], array_keys($result->errors));
    }

    public function test_campo_enviado_como_array_se_trata_como_vacio(): void
    {
        $result = $this->validator()->validate(['nombre' => ['x'], 'email' => 'ana@test.uy']);

        self::assertSame('Ingresá tu nombre.', $result->errors['nombre']);
    }

    #[DataProvider('nombresValidos')]
    public function test_acepta_nombres_validos(string $nombre): void
    {
        self::assertTrue($this->validator()->validate(['nombre' => $nombre] + self::VALID)->isValid());
    }

    public static function nombresValidos(): iterable
    {
        yield 'simple'           => ['Ana'];
        yield 'compuesto'        => ['Ana Laura'];
        yield 'tildes y ñ'       => ['Ñandú Pérez Gómez'];
        yield 'diéresis'         => ['Agüero'];
        yield 'mayúsculas tilde' => ['ÁLVARO ÍÑIGUEZ'];
    }

    #[DataProvider('nombresInvalidos')]
    public function test_rechaza_nombres_invalidos(string $nombre, string $mensaje): void
    {
        $result = $this->validator()->validate(['nombre' => $nombre] + self::VALID);

        self::assertSame($mensaje, $result->errors['nombre'] ?? null);
    }

    public static function nombresInvalidos(): iterable
    {
        $soloLetras = 'El nombre solo puede contener letras y espacios.';

        yield 'vacío'             => ['', 'Ingresá tu nombre.'];
        yield 'solo espacios'     => ['    ', 'Ingresá tu nombre.'];
        yield 'con números'       => ['Juan2', $soloLetras];
        yield 'con guion'         => ['Ana-Laura', $soloLetras];
        yield 'con apóstrofo'     => ["O'Neill", $soloLetras];
        yield 'etiqueta HTML'     => ['<script>alert(1)</script>', $soloLetras];
        yield 'otro alfabeto'     => ['Анна', $soloLetras];
        yield 'supera 100'        => [str_repeat('a', 101), 'El nombre no puede superar los 100 caracteres.'];
    }

    #[DataProvider('emailsInvalidos')]
    public function test_rechaza_emails_invalidos(string $email, string $mensaje): void
    {
        $result = $this->validator()->validate(['email' => $email] + self::VALID);

        self::assertSame($mensaje, $result->errors['email'] ?? null);
    }

    public static function emailsInvalidos(): iterable
    {
        $formato = 'Ingresá un email válido, por ejemplo nombre@dominio.com.';

        yield 'vacío'               => ['', 'Ingresá tu email.'];
        yield 'solo espacios'       => ['   ', 'Ingresá tu email.'];
        yield 'sin arroba'          => ['juan.test.uy', $formato];
        yield 'doble arroba'        => ['juan@@test.uy', $formato];
        yield 'sin dominio'         => ['juan@', $formato];
        yield 'sin extensión'       => ['juan@localhost', $formato];
        yield 'extensión de 1 letra' => ['juan@test.u', $formato];
        yield 'puntos seguidos'     => ['juan..perez@test.uy', $formato];
        yield 'empieza con punto'   => ['.juan@test.uy', $formato];
        yield 'dominio con guion'   => ['juan@-test.uy', $formato];
        yield 'espacio interno'     => ['juan perez@test.uy', $formato];
        yield 'inyección SQL'       => ["a' OR 1=1 --@x.com", $formato];
        yield 'supera 254'          => [str_repeat('a', 250) . '@x.uy', $formato];
    }

    public function test_acepta_email_con_subdominio_y_signo_mas(): void
    {
        $result = $this->validator()->validate(['email' => 'juan.perez+tag@mail.empresa.com.uy'] + self::VALID);

        self::assertTrue($result->isValid());
    }

    public function test_email_duplicado_sin_distinguir_mayusculas(): void
    {
        $validator = $this->validator(emails: ['jose@mail.com']);

        $result = $validator->validate(['email' => 'JOSE@Mail.com'] + self::VALID);

        self::assertSame('Este email ya está registrado.', $result->errors['email'] ?? null);
    }

    #[DataProvider('telefonosInvalidos')]
    public function test_rechaza_telefonos_invalidos(string $telefono, string $mensaje): void
    {
        $result = $this->validator()->validate(['telefono' => $telefono] + self::VALID);

        self::assertSame($mensaje, $result->errors['telefono'] ?? null);
    }

    public static function telefonosInvalidos(): iterable
    {
        yield 'con +598'        => ['+59897680102', 'Ingresá el celular sin el código de país (+598), por ejemplo 097680102.'];
        yield 'con 598'         => ['59897680102', 'Ingresá el celular sin el código de país (+598), por ejemplo 097680102.'];
        yield 'con espacios'    => ['097 680 102', 'Ingresá el celular sin espacios ni guiones, por ejemplo 097680102.'];
        yield 'con guiones'     => ['097-680-102', 'Ingresá el celular sin espacios ni guiones, por ejemplo 097680102.'];
        yield 'con letras'      => ['09abc1234', 'El celular solo puede contener números.'];
        yield '8 dígitos'       => ['09768010', 'El celular debe tener exactamente 9 dígitos.'];
        yield '10 dígitos'      => ['0976801020', 'El celular debe tener exactamente 9 dígitos.'];
        yield 'no empieza 09'   => ['123456789', 'El celular debe empezar con 09.'];
        yield 'empieza con 08'  => ['087680102', 'El celular debe empezar con 09.'];
    }

    public function test_telefono_duplicado(): void
    {
        $validator = $this->validator(telefonos: ['097680102']);

        $result = $validator->validate(['telefono' => '097680102'] + self::VALID);

        self::assertSame('Este teléfono ya está registrado.', $result->errors['telefono'] ?? null);
    }

    /**
     * @param list<string> $emails
     * @param list<string> $telefonos
     */
    private function validator(array $emails = [], array $telefonos = []): PersonaValidator
    {
        return new PersonaValidator(new InMemoryExistenceChecker($emails, $telefonos));
    }
}
