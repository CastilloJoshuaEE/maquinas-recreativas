FROM php:8.2-apache

# Instalar dependencias del sistema (usando apt para Debian)
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    curl \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    autoconf \
    g++ \
    make \
    default-mysql-client \
    postgresql-client \
    libpq-dev \
    netcat-openbsd \
    && rm -rf /var/lib/apt/lists/*

# Instalar extensiones PHP
RUN docker-php-ext-configure gd --with-freetype --with-jpeg
RUN docker-php-ext-install -j$(nproc) \
    pdo \
    pdo_mysql \
    pdo_pgsql \
    mysqli \
    zip \
    gd \
    mbstring \
    opcache \
    bcmath \
    sockets

# Instalar Redis extension
RUN pecl install redis && docker-php-ext-enable redis

# Instalar Composer
COPY --from=composer:2.6 /usr/bin/composer /usr/bin/composer

# Crear directorios necesarios
RUN mkdir -p /var/www/html/backend/storage/cache /var/www/html/backend/storage/logs

# Configurar PHP
COPY php.ini /usr/local/etc/php/php.ini
RUN printf "display_errors=Off\nlog_errors=On\nexpose_php=Off\n" > /usr/local/etc/php/conf.d/zz-prod.ini

# Copiar script de entrada
COPY docker-entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

WORKDIR /var/www/html/backend

# Copiar el código fuente
COPY . .

# Instalar dependencias de Composer
RUN composer install --no-dev --no-interaction --optimize-autoloader

# Establecer permisos
RUN chown -R www-data:www-data /var/www/html/backend \
    && chmod -R 775 /var/www/html/backend/storage

# Configurar Apache para apuntar al directorio public
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf && \
    sed -i 's!/var/www/html!/var/www/html/backend/public!g' /etc/apache2/sites-available/000-default.conf && \
    sed -i 's!/var/www/html!/var/www/html/backend/public!g' /etc/apache2/conf-available/docker-php.conf

# Habilitar el módulo de reescritura de Apache
RUN a2enmod rewrite headers

# Copiar configuración de Apache personalizada si existe
COPY apache.conf /etc/apache2/conf-available/custom.conf
RUN a2enconf custom || true
RUN printf "ServerTokens Prod\nServerSignature Off\n" > /etc/apache2/conf-available/zz-hardening.conf && a2enconf zz-hardening
# Render indica el puerto en $PORT
ENV PORT=10000
RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf && sed -i 's/:80>/:${PORT}>/' /etc/apache2/sites-available/000-default.conf

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]