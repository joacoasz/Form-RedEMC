# Proceso con IA

## Herramientas utilizadas y para qué

- **Claude Code** (app de escritorio de Claude), como asistente durante todo el desarrollo:
  - **Entender la consigna y las herramientas nuevas:** qué es Railway, cómo funciona Ajax y Composer.
  - **Discutir decisiones de diseño** antes de implementarlas: estructura del endpoint, capas del backend, scroll o paginación, vista móvil.
  - **Generar código** a partir de esas decisiones: backend en PHP, frontend con jQuery y Bootstrap, Docker y tests con PHPUnit.
  - **Verificar:** probar la API con casos válidos e inválidos, revisar la página en un navegador en tamaño escritorio y celular, y comprobar las cabeceras de seguridad.

Las decisiones de arquitectura y diseño las tomé yo; cada cambio lo revisé y lo commiteé por separado.

## Prompts clave

1. > "Quiero que comiences con lo que sería el backend: definir el endpoint y las verificaciones. Los mensajes de error que se le muestren al usuario también quiero que salgan del backend para que sea más robusto."

   Definió que toda regla y todo mensaje vivieran en el servidor, y que el frontend solo los mostrara.

2. > "Pienso una estructura con el endpoint POST para agregar una persona (donde se puede ampliar luego algún PUT, PATCH o DELETE). Para el frontend se me ocurrió una sola ventana dividida en dos para computadora, y dos ventanas en caso de usarse un dispositivo móvil."

   De acá salió el recurso `personas` pensado para crecer y las pestañas en móvil sin recargar la página.

3. > "Pero se está llamando al repository directo desde el controller, ¿eso es correcto?"

   Esta pregunta llevó a agregar la capa de servicio (ver abajo).

## Algo que la IA propuso y rechacé o corregí

- **El controlador llamaba directo al repositorio y manejaba errores de MySQL.** La primera versión del backend tenía en el controlador la lógica para resolver dos envíos simultáneos con el mismo email, atrapando `PDOException`. Lo cuestioné porque el controlador debería ocuparse solo de HTTP. Se agregó `PersonaService` y el repositorio pasó a expresar el duplicado con una excepción propia, así PDO no sale de la capa de datos.
- **Comentarios de más.** La estructura inicial traía comentarios que explicaban *qué* hace el código. Los quité y dejé solo los que explican *por qué* (por ejemplo, por qué el índice único del email no distingue mayúsculas).
- **Diseño:** saqué el contador de registros que la IA había puesto en la pestaña "Listado" del celular, porque recargaba visualmente la interfaz.

## Algo que aprendí

Nunca había usado PHP: esta prueba fue mi primer proyecto con el lenguaje. Usé la IA para entender cada pieza a medida que aparecía (PDO y las consultas preparadas, los namespaces con autoload PSR-4, Composer y `vendor/`) en lugar de solo aceptar el código generado.

También aprendí que la validación previa no alcanza para garantizar datos únicos: si dos envíos con el mismo email llegan a la vez, los dos pueden pasar el chequeo antes de que alguno se guarde. La garantía real la da el índice `UNIQUE` de la base, y la aplicación tiene que traducir ese error en un mensaje claro para el usuario. Lo comprobé con un test que simula ese caso.
