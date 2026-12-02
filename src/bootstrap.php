<?php

declare(strict_types=1);

// Punto de entrada común para todos los scripts PHP (páginas y endpoints de la API).

date_default_timezone_set('America/Montevideo');

// En producción nunca se muestran errores al usuario: se registran en el log.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Autoload simple: la clase Foo vive en src/Foo.php.
spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});
