#!/bin/sh
set -e
# Railway indica el puerto en PORT.
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
php /opt/app/deploy/migrate.php || echo "Aviso: la migración falló, revisa los registros."
exec apache2-foreground
