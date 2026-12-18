#!/usr/bin/env bash
# SGR - Genera un certificado HTTPS interno (sin costo) para el servidor.
#
# Necesario para que los equipos puedan instalar SGR como app de escritorio
# (PWA) desde Edge/Chrome: los navegadores exigen HTTPS para eso.
#
# Crea una CA propia de SGR (una sola vez) y un certificado de servidor firmado
# por ella. Los equipos solo deben confiar en la CA (sgr-ca.crt) UNA vez; el
# certificado del servidor se puede renovar después sin volver a tocarlos.
#
# Uso (en el servidor, desde la raíz del repo):
#   ./scripts/generar-certificado-https.sh 192.168.3.196
#   ./scripts/generar-certificado-https.sh 192.168.3.196 sgr.empresa.local
#
# Resultado en docker/certs/ (gitignorado, fuera de public/ → no se sirve por web):
#   sgr.crt / sgr.key      certificado del servidor (lo usa Apache, ver docker/php/sgr-ssl.conf)
#   sgr-ca.crt             CA a distribuir a los equipos (GPO/Intune o scripts/instalar-ca-sgr.ps1)
#   ca/sgr-ca.key          clave privada de la CA — NO distribuir, respaldar en lugar seguro
#
# Después: reiniciar el contenedor (docker compose restart app_php) y abrir
# https://<IP>:8443 desde un equipo que confíe en la CA.
set -euo pipefail

if [ $# -lt 1 ]; then
    echo "Uso: $0 <IP-del-servidor> [nombre-dns ...]" >&2
    exit 1
fi

DIR="$(cd "$(dirname "$0")/.." && pwd)/docker/certs"
mkdir -p "$DIR/ca"
chmod 700 "$DIR/ca"

DIAS_CA=3650      # 10 años
DIAS_SERVIDOR=825 # ~2 años

# --- SAN: IPs y nombres DNS ---------------------------------------------------
SAN=""
i=1; j=1
for h in "$@"; do
    if [[ "$h" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
        SAN+="IP.$i = $h"$'\n'; i=$((i+1))
    else
        SAN+="DNS.$j = $h"$'\n'; j=$((j+1))
    fi
done
SAN+="DNS.$j = localhost"$'\n'
SAN+="IP.$i = 127.0.0.1"$'\n'

# --- 1. CA (solo si no existe: reutilizarla evita redistribuirla) -------------
if [ ! -f "$DIR/ca/sgr-ca.key" ]; then
    echo "==> Creando CA interna de SGR"
    openssl genrsa -out "$DIR/ca/sgr-ca.key" 4096
    chmod 600 "$DIR/ca/sgr-ca.key"
    openssl req -x509 -new -key "$DIR/ca/sgr-ca.key" -sha256 -days "$DIAS_CA" \
        -subj "/CN=SGR CA interna/O=SGR" \
        -addext "basicConstraints=critical,CA:TRUE,pathlen:0" \
        -addext "keyUsage=critical,keyCertSign,cRLSign" \
        -out "$DIR/sgr-ca.crt"
else
    echo "==> Reutilizando CA existente ($DIR/ca/sgr-ca.key)"
fi

# --- 2. Certificado del servidor ---------------------------------------------
echo "==> Generando certificado del servidor para: $*"
CNF="$(mktemp)"
trap 'rm -f "$CNF" "$DIR/sgr.csr"' EXIT
cat > "$CNF" <<EOF
[req]
distinguished_name = dn
prompt = no
[dn]
CN = $1
O = SGR
[ext]
basicConstraints = critical,CA:FALSE
keyUsage = critical,digitalSignature,keyEncipherment
extendedKeyUsage = serverAuth
subjectAltName = @san
[san]
$SAN
EOF

openssl genrsa -out "$DIR/sgr.key" 2048
# Apache lee la clave como root al arrancar (antes de bajar a www-data): 600 basta.
chmod 600 "$DIR/sgr.key"
openssl req -new -key "$DIR/sgr.key" -config "$CNF" -out "$DIR/sgr.csr"
openssl x509 -req -in "$DIR/sgr.csr" -CA "$DIR/sgr-ca.crt" -CAkey "$DIR/ca/sgr-ca.key" \
    -CAcreateserial -CAserial "$DIR/ca/sgr-ca.srl" \
    -days "$DIAS_SERVIDOR" -sha256 -extfile "$CNF" -extensions ext -out "$DIR/sgr.crt"

chmod 644 "$DIR/sgr.crt" "$DIR/sgr-ca.crt"

echo
echo "Listo:"
echo "  Servidor: $DIR/sgr.crt (vence en $DIAS_SERVIDOR días)"
echo "  CA para los equipos: $DIR/sgr-ca.crt"
echo
echo "Siguientes pasos:"
echo "  1. docker compose restart app_php    (o podman-compose, según el entorno)"
echo "  2. Abrir el puerto 8443 en el firewall si aplica (p. ej. sudo ufw allow 8443/tcp)"
echo "  3. Distribuir sgr-ca.crt a los equipos (ver docs/app-instalable.md)"
