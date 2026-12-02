#!/bin/sh
# Arranque del contenedor: primero crea la tabla si falta y después levanta Apache.
# Si la migración falla, el contenedor termina con error y Railway lo reinicia.
set -e

php /var/www/html/bin/migrate.php
exec apache2-foreground
