# Form-RedEMC

Formulario de registro de personas con listado en tiempo real.
Hecho con HTML, CSS, Bootstrap, JavaScript/jQuery, PHP y MySQL.

## Estructura

```
├── public/              # Raíz web: lo único accesible desde el navegador
│   ├── index.php        # Página con el formulario y el listado
│   ├── api/             # Endpoints que se llaman por Ajax
│   └── assets/          # CSS y JS propios
├── src/                 # Lógica PHP (conexión, validación, acceso a datos)
├── database/schema.sql  # Estructura de la tabla
├── Dockerfile           # Imagen PHP + Apache (la misma que usa Railway)
└── docker-compose.yml   # Entorno local: app + MySQL
```

## Ejecutar en local

Requiere Docker.

```bash
docker compose up -d --build
```

La app queda en http://localhost:8080. La tabla se crea sola la primera vez que arranca MySQL.

## Deploy en Railway

_Pendiente._
