FROM php:8.2-apache

# Extensión PDO para MySQL (necesaria por config/db.php)
RUN docker-php-ext-install pdo_mysql

# Evitar el aviso "Could not reliably determine the ServerName"
RUN printf 'ServerName localhost\n' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# El bind mount deja .env dentro del docroot: bloquea todos los archivos ocultos.
RUN printf '<FilesMatch "^\\.">\n    Require all denied\n</FilesMatch>\n' \
    > /etc/apache2/conf-available/hide-dotfiles.conf \
    && a2enconf hide-dotfiles

WORKDIR /var/www/html
COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
