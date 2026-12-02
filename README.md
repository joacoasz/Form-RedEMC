# Form-RedEMC

Formulario de registro de personas con listado actualizado al instante, hecho para la prueba técnica de RedEMC.

**Stack:** HTML, CSS, Bootstrap 5, JavaScript/jQuery, PHP 8.3 y MySQL 8.

## Funcionalidades

- **Formulario** con nombre, email y teléfono (opcional), enviado por Ajax.
- **Validaciones en el backend** con expresiones regulares; los mensajes de error se generan en el servidor y se muestran debajo de cada campo, sin perder lo ingresado.
  - **Nombre:** obligatorio (solo espacios cuenta como vacío), únicamente letras y espacios, con tildes, ü y ñ.
  - **Email:** obligatorio, formato estricto y único sin distinguir mayúsculas (`Ana@Mail.com` = `ana@mail.com`).
  - **Teléfono:** opcional; si se completa, celular uruguayo de 9 dígitos que empieza con `09` (ej.: `097680102`), sin espacios, guiones ni `+598`, y único. Cada error de formato tiene su propio mensaje.
- **Fecha de creación** guardada en la base, en hora de Uruguay.
- **Listado** paginado de a 8 registros, del más nuevo al más viejo, sin recargar la página. El registro recién creado aparece primero y resaltado.
- **Responsive:** en escritorio, formulario y listado lado a lado; en pantallas chicas son dos pestañas y al guardar se pasa sola al listado.
- Maquetado sin tablas, solo con `div` y elementos semánticos.

## Arquitectura

```
Navegador (jQuery)  ──Ajax──▶  public/api/personas.php
                                       │
                               PersonasController      solo HTTP: entrada y códigos de respuesta
                                       │
                                PersonaService          valida, guarda y resuelve duplicados simultáneos
                                  │          │
                       PersonaValidator   PersonaRepository   reglas y mensajes │ SQL con PDO
                                  │
                       PersonaExistenceChecker (interfaz)
```

- El **validador** depende de una interfaz (`PersonaExistenceChecker`) y no del repositorio concreto, por eso se testea sin base de datos.
- El **repositorio** es lo único que conoce PDO: convierte el error de clave duplicada de MySQL en `DuplicatePersonaException`.
- Si dos envíos con el mismo email pasan la validación a la vez, los **índices `UNIQUE`** de MySQL frenan el segundo y el servicio lo responde como un error de validación normal.
- Agregar `PUT`, `PATCH` o `DELETE` implica sumar un caso en `personas.php` y un método en el controlador, el servicio y el repositorio.

## Estructura

```
├── public/                  # Raíz web: lo único accesible desde el navegador
│   ├── index.php            # Página con el formulario y el listado
│   ├── api/personas.php     # Endpoint del recurso personas (GET y POST)
│   └── assets/              # CSS y JS propios
├── src/                     # Lógica PHP, namespace App\ (autoload PSR-4 en src/bootstrap.php)
│   ├── Persona/             # Servicio, validador, repositorio y excepciones del recurso personas
│   ├── Http/                # Controlador y respuesta JSON
│   ├── Validation/          # Resultado y excepción de validación, reutilizables
│   └── Database/            # Conexión PDO
├── tests/                   # PHPUnit: unitarios (sin base) e integración (MySQL)
├── database/schema.sql      # Estructura de la tabla
├── docker/apache/           # Configuración de seguridad de Apache
├── Dockerfile               # Imagen PHP + Apache (la misma que usa Railway)
└── docker-compose.yml       # Entorno local: app, MySQL, tests y Composer
```

Convención de nombres: lo técnico en inglés (`store`, `paginate`, `Repository`) y el dominio en español (`Persona`, `nombre`, `telefono`), igual que la consigna y la tabla.

## API

### `GET /api/personas.php?page=N`

Devuelve 8 personas por página, las más recientes primero. `page` es opcional (por defecto 1).

```json
{
  "data": [
    { "id": 2, "nombre": "Ana", "email": "ana@test.uy", "telefono": null, "fecha_creacion": "2026-12-02 11:49:46" }
  ],
  "meta": { "page": 1, "per_page": 8, "total": 2, "total_pages": 1 }
}
```

### `POST /api/personas.php`

Recibe `nombre`, `email` y `telefono` como formulario (`application/x-www-form-urlencoded`).

| Respuesta | Cuándo | Cuerpo |
|---|---|---|
| `201` | Se guardó | `message` y `data` con la persona creada |
| `422` | Datos inválidos o duplicados | `message` y `errors` con un mensaje por campo |
| `405` | Otro método HTTP | `message` |
| `500` | Error inesperado (se registra en el log, sin detalles al usuario) | `message` |

```json
{
  "message": "Revisá los datos ingresados.",
  "errors": {
    "email": "Este email ya está registrado.",
    "telefono": "Ingresá el celular sin espacios ni guiones, por ejemplo 097680102."
  }
}
```

## Seguridad

- **Consultas preparadas** reales con PDO (`ATTR_EMULATE_PREPARES` desactivado): sin riesgo de SQL injection.
- **Validación en el servidor**: el navegador no valida (`novalidate`); toda regla y todo mensaje vive en el backend.
- **XSS**: el frontend inserta los datos del usuario con `.text()`, nunca como HTML. Además, la `Content-Security-Policy` solo permite scripts propios y de los CDN usados.
- **Subresource Integrity** en Bootstrap y jQuery: si el CDN sirviera un archivo alterado, el navegador no lo ejecuta.
- **Cabeceras** en todas las respuestas: `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` y `Strict-Transport-Security`.
- **Versiones ocultas**: Apache y PHP no informan su versión y `TRACE` está desactivado.
- **Código fuera de la web**: la raíz pública es `public/`; `src/`, `tests/` y `database/` no se pueden pedir desde el navegador.
- **Credenciales en variables de entorno**, nunca en el repositorio.
- **Errores internos ocultos** al usuario (`display_errors` desactivado) y registrados en el log.

No hay token CSRF porque la app no tiene sesiones ni usuarios autenticados que un atacante pueda aprovechar.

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
- **Integration** (`tests/Integration`): repositorio, servicio y controlador contra MySQL real, incluido el caso de dos envíos simultáneos con el mismo email.

Los tests de integración usan una base aparte (`redemc_test`) que crean y vacían solos, y se niegan a correr sobre una base cuyo nombre no termine en `_test`. Composer y PHPUnit son solo de desarrollo: no forman parte de la imagen que se despliega.

## Deploy en Railway

_Pendiente._

## Posibles mejoras

- **Protección contra spam**: límite de envíos por IP o captcha.
- **Paginación por cursor** (`WHERE id < ?`) en lugar de `OFFSET`, si la tabla creciera a cientos de miles de filas.
