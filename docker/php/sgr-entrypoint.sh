#!/bin/sh
# SGR - Entrypoint del contenedor app_php.
# Habilita el sitio HTTPS (puerto 443 del contenedor) solo si hay certificado;
# si no, Apache arranca únicamente en HTTP como siempre (no rompe entornos sin HTTPS).
set -e

: "${SGR_SSL_CERT:=/var/www/html/docker/certs/sgr.crt}"
: "${SGR_SSL_KEY:=/var/www/html/docker/certs/sgr.key}"
export SGR_SSL_CERT SGR_SSL_KEY

if [ -f "$SGR_SSL_CERT" ] && [ -f "$SGR_SSL_KEY" ]; then
    a2ensite -q sgr-ssl >/dev/null
    echo "SGR: HTTPS habilitado ($SGR_SSL_CERT)"
else
    a2dissite -q sgr-ssl >/dev/null 2>&1 || true
    echo "SGR: sin certificado en $SGR_SSL_CERT — solo HTTP (la app instalable/PWA requiere HTTPS)"
fi

exec docker-php-entrypoint "$@"
