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
├── bin/migrate.php          # Crea la tabla si no existe (corre al arrancar el contenedor)
├── database/schema.sql      # Estructura de la tabla
├── docker/
│   ├── start.sh             # Arranque: migración y después Apache
│   └── apache/              # Configuración de seguridad de Apache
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

## Ejecutar en local

Requiere Docker.

```bash
docker compose up -d --build
```

La app queda en http://localhost:8080. La tabla se crea sola al arrancar (ver [Creación automática de la tabla](#creación-automática-de-la-tabla)).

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

App publicada: **https://form-redemc-production.up.railway.app**

La app y la base MySQL son dos servicios del mismo proyecto de Railway. Railway construye la imagen a partir del `Dockerfile` del repositorio, la misma que se usa en local.

1. **Crear el proyecto desde el repositorio:** *New Project → Deploy from GitHub repo → Form-RedEMC*. Railway detecta el `Dockerfile` y despliega solo en cada push a `main`.
2. **Agregar la base:** en el mismo proyecto, *+ Add → Database → MySQL*.
3. **Conectar la app con la base:** en el servicio de la app, pestaña *Variables* → *Raw Editor*:
   ```
   MYSQLHOST=${{MySQL.MYSQLHOST}}
   MYSQLPORT=${{MySQL.MYSQLPORT}}
   MYSQLUSER=${{MySQL.MYSQLUSER}}
   MYSQLPASSWORD=${{MySQL.MYSQLPASSWORD}}
   MYSQLDATABASE=${{MySQL.MYSQLDATABASE}}
   PORT=8080
   ```
   Las variables `${{MySQL.…}}` son referencias: Railway las completa con los datos del servicio MySQL, así las credenciales nunca se copian a mano ni quedan en el repositorio. La conexión viaja por la red privada del proyecto. `PORT` es el puerto en el que escucha Apache dentro del contenedor.
4. **Publicar la app:** *Settings → Networking → Generate Domain*, con el puerto `8080`.

No hace falta ningún paso manual sobre la base: la tabla se crea en el primer arranque.

### Creación automática de la tabla

Al arrancar, el contenedor ejecuta `docker/start.sh`, que corre `bin/migrate.php` y después levanta Apache. La migración aplica `database/schema.sql`, que usa `CREATE TABLE IF NOT EXISTS`, así que en los arranques siguientes no modifica nada ni toca los datos.

Si la base todavía no acepta conexiones (por ejemplo, durante el primer deploy), la migración reintenta cada 2 segundos hasta 30 veces. Si aun así falla, el contenedor termina con error y Railway lo reinicia.

En los logs del deploy (*Deployments → View logs*) se ve `Migración: esquema aplicado.` antes del arranque de Apache.

### Verificación

Desde el link público se probó el flujo completo: un registro válido se guarda en la base de Railway y aparece primero en el listado; los datos inválidos y duplicados devuelven sus mensajes de error. Se revisó en Chrome, en Safari y en un celular. También se comprobó que las cabeceras de seguridad llegan por https y que `src/` y `database/` no son accesibles desde la web.

## Posibles mejoras

- **Protección contra spam**: límite de envíos por IP o captcha.
- **Paginación por cursor** (`WHERE id < ?`) en lugar de `OFFSET`, si la tabla creciera a cientos de miles de filas.
