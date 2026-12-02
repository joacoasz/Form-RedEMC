# Form-RedEMC

Formulario de registro de personas con listado en tiempo real.
Hecho con HTML, CSS, Bootstrap, JavaScript/jQuery, PHP y MySQL.

## Estructura

```
├── public/              # Raíz web: lo único accesible desde el navegador
│   ├── index.php        # Página con el formulario y el listado
│   ├── api/             # Endpoints que se llaman por Ajax
│   └── assets/          # CSS y JS propios
├── src/                 # Lógica PHP, namespace App\ (autoload PSR-4 en src/bootstrap.php)
│   ├── Persona/         # Servicio, validador, repositorio y excepciones del recurso personas
│   ├── Http/            # Controlador y respuesta JSON
│   ├── Validation/      # Resultado y excepción de validación, reutilizables
│   └── Database/        # Conexión PDO
├── docker/apache/       # Configuración de seguridad de Apache (cabeceras, versiones ocultas)
├── tests/               # PHPUnit: unitarios (sin base) e integración (MySQL)
├── database/schema.sql  # Estructura de la tabla
├── Dockerfile           # Imagen PHP + Apache (la misma que usa Railway)
└── docker-compose.yml   # Entorno local: app + MySQL + herramientas
```

## Ejecutar en local

Requiere Docker.

```bash
docker compose up -d --build
```

La app queda en http://localhost:8080. La tabla se crea sola la primera vez que arranca MySQL.

## Tests

Instalar las dependencias de desarrollo (una sola vez):

```bash
docker compose run --rm composer install
```

Correr la suite:

```bash
docker compose run --rm tests
```

- **Unit** (`tests/Unit`): reglas y mensajes del validador, sin base de datos.
- **Integration** (`tests/Integration`): repositorio, servicio y controlador contra MySQL real,
  incluido el caso de dos envíos simultáneos con el mismo email.

Los tests de integración usan una base aparte (`redemc_test`) que crean y vacían solos;
se niegan a correr sobre una base cuyo nombre no termine en `_test`.
Composer y PHPUnit son solo de desarrollo: no forman parte de la imagen que se despliega.

## Deploy en Railway

_Pendiente._
