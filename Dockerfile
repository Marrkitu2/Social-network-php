FROM php:8.3-apache

# Extensiones: PDO MySQL, GD (con WebP y JPEG para procesar imágenes) e intl.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd \
    && rm -rf /var/lib/apt/lists/*

# Apache sirve solo la carpeta public/ y usa el .htaccess para el front controller.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && a2enmod rewrite headers \
    && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && echo 'ServerTokens Prod\nServerSignature Off' > /etc/apache2/conf-available/security-hardening.conf \
    && a2enconf security-hardening

# Límites de subida de PHP acordes con la app (imágenes de hasta 5 MB).
RUN printf 'upload_max_filesize=6M\npost_max_size=8M\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html
COPY . .
RUN chown -R www-data:www-data public/uploads

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint
ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]
