<?php

declare(strict_types=1);

// Punto de entrada común para todos los scripts PHP (páginas y endpoints de la API).

date_default_timezone_set('America/Montevideo');

// En producción nunca se muestran errores al usuario: se registran en el log.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Autoload PSR-4: la clase App\Persona\PersonaService vive en src/Persona/PersonaService.php.
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
