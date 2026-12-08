#!/bin/sh
set -e
# Railway indica el puerto en PORT.
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
# Apache solo admite un MPM: deja prefork (el que usa mod_php).
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || a2enmod mpm_prefork >/dev/null
echo "MPM activos: $(ls /etc/apache2/mods-enabled | grep mpm | tr '\n' ' ') | puerto $PORT"
php /opt/app/deploy/migrate.php || echo "Aviso: la migración falló, revisa los registros."
exec apache2-foreground
