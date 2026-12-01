FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql

# Configuración de producción: no muestra errores al visitante
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'output_buffering=4096\nsession.cookie_httponly=1\nsession.cookie_secure=1\nsession.cookie_samesite=Lax\n' > "$PHP_INI_DIR/conf.d/portal.ini"

# bd/ solo se usa por consola: nadie puede abrirla desde el navegador
RUN printf '<Directory /var/www/html/bd>\n    Require all denied\n</Directory>\n' > /etc/apache2/conf-available/portal.conf \
    && a2enconf portal

COPY . /var/www/html/
# Los datos de MySQL se leen de las variables del servicio
RUN mv railway/conexion_railway.php php/conexion_hosting.php && rmdir railway
RUN cp img/equipos/subidas/.htaccess /opt/subidas.htaccess

# El volumen de fotos se monta como root: se le da a Apache antes de arrancar.
# inicializar.php crea las tablas la primera vez; si falla, el portal no arranca.
# Railway indica el puerto en PORT. rm: solo puede quedar un MPM activo (prefork).
CMD ["sh", "-c", "rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*; a2enmod -q mpm_prefork; sed -i \"s/^Listen 80$/Listen ${PORT:-80}/\" /etc/apache2/ports.conf; sed -i \"s/:80>/:${PORT:-80}>/\" /etc/apache2/sites-available/000-default.conf; mkdir -p img/equipos/subidas; cp -n /opt/subidas.htaccess img/equipos/subidas/.htaccess; chown -R www-data:www-data img/equipos/subidas; php bd/inicializar.php && exec apache2-foreground"]
