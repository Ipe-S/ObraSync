FROM php:8.3-apache

# Zona horaria del sistema (Chile) — sin esto, tanto date()/gmdate() de PHP
# como los timestamps que ZipArchive graba en cada entrada de un .zip/.xlsx
# (ZipWriter, XlsxWriter) quedan en UTC, 3-4 horas adelantados respecto a
# la hora real del usuario (detectado 2026-09-28: el .xlsx generado por
# CargaBeneficiosController::exportar() mostraba la hora de creación en
# UTC en vez de la hora de Chile).
ENV TZ=America/Santiago

# Instalar dependencias del sistema + ODBC drivers para SQL Server
RUN apt-get update && apt-get install -y \
    gnupg2 \
    curl \
    apt-transport-https \
    unixodbc-dev \
    libzip-dev \
    zlib1g-dev \
    tzdata \
    && ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone \
    && curl -fsSL https://packages.microsoft.com/keys/microsoft.asc | gpg --dearmor -o /usr/share/keyrings/microsoft-prod.gpg \
    && curl -fsSL https://packages.microsoft.com/config/debian/12/prod.list | tee /etc/apt/sources.list.d/mssql-release.list \
    && apt-get update \
    && ACCEPT_EULA=Y apt-get install -y msodbcsql18 \
    && pecl install sqlsrv pdo_sqlsrv \
    && docker-php-ext-enable sqlsrv pdo_sqlsrv \
    && docker-php-ext-install zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Habilitar mod_rewrite para .htaccess
RUN a2enmod rewrite

# HTTPS opcional (requerido para instalar SGR como app de escritorio/PWA).
# El sitio solo se activa si hay certificado montado — ver sgr-entrypoint.sh.
RUN a2enmod ssl
COPY docker/php/sgr-ssl.conf /etc/apache2/sites-available/sgr-ssl.conf
COPY docker/php/sgr-entrypoint.sh /usr/local/bin/sgr-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/sgr-entrypoint /etc/apache2/sites-available/sgr-ssl.conf \
    && chmod +x /usr/local/bin/sgr-entrypoint

# Configurar DocumentRoot apuntando a /public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Permitir .htaccess (AllowOverride All)
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Aumentar límites de upload para carga masiva
RUN echo "upload_max_filesize = 140M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 150M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_execution_time = 180" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "memory_limit = 256M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_file_uploads = 100" >> /usr/local/etc/php/conf.d/uploads.ini

# date.timezone de PHP (independiente del TZ del sistema operativo) —
# sin esto, date()/gmdate()/DateTime por defecto siguen en UTC aunque el
# sistema operativo ya tenga la zona de Chile configurada.
RUN echo "date.timezone = America/Santiago" > /usr/local/etc/php/conf.d/timezone.ini

EXPOSE 80 443

ENTRYPOINT ["sgr-entrypoint"]
CMD ["apache2-foreground"]
