# Utiliser l'image PHP officielle avec Apache
FROM php:8.2-apache

# Installer les extensions PHP necessaires
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    && docker-php-ext-install zip pdo pdo_mysql mysqli \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Installer Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Definir le repertoire de travail
WORKDIR /var/www/html

# Copier les fichiers composer
COPY composer.json ./

# Installer les dependances PHP
RUN composer install --no-dev --optimize-autoloader --no-scripts

# Copier le reste de l'application
COPY . .

# Configurer Apache pour utiliser le dossier public
RUN sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf

# Activer mod_rewrite pour les URL propres
RUN a2enmod rewrite

# Autoriser .htaccess (rewrite)
RUN printf '%s\n' \
  '<Directory /var/www/html/public>' \
  '  AllowOverride All' \
  '  Require all granted' \
  '</Directory>' \
  > /etc/apache2/conf-available/allowoverride.conf \
  && a2enconf allowoverride

# Donner les permissions appropriees
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Entrypoint pour supporter PORT dynamique (Render)
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Exposer le port 80
EXPOSE 80

# Demarrer Apache
ENTRYPOINT ["docker-entrypoint.sh"]
