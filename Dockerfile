FROM php:8.3-apache
RUN a2dismod -f mpm_event mpm_worker || true \
 && a2enmod mpm_prefork \
 && docker-php-ext-install mysqli \
 && a2enmod headers rewrite \
 && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf
COPY . /tmp/src
# El código público va a /var/www/html; el esquema SQL y el migrador quedan fuera de la web.
RUN mkdir -p /opt/app \
 && cp -r /tmp/src/sql /tmp/src/deploy /opt/app/ \
 && cp -r /tmp/src/. /var/www/html/ \
 && cd /var/www/html \
 && rm -rf sql deploy instalar.php crear_admin.php Dockerfile .dockerignore README.md \
        config_local.php config_local.php.example respaldos_locales base_de_datos_tienda.sql .git .gitignore \
 && chmod +x /opt/app/deploy/entrypoint.sh \
 && sed -i 's/\r$//' /opt/app/deploy/entrypoint.sh \
 && rm -rf /tmp/src \
 && chown -R www-data:www-data /var/www/html
CMD ["/opt/app/deploy/entrypoint.sh"]
