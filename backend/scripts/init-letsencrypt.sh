#!/usr/bin/env bash
# Issue the first Let's Encrypt certificate for DOMAIN.
#
# Nginx refuses to start without a certificate, so this script boots it with a
# throwaway self-signed certificate, asks certbot for the real one, then
# reloads Nginx. Renewals are handled by the certbot container afterwards.
#
# Usage: bash scripts/init-letsencrypt.sh
# Set LETSENCRYPT_STAGING=1 to test against the staging endpoint.
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
    echo "Missing backend/.env" >&2
    exit 1
fi

set -a
# shellcheck disable=SC1091
. ./.env
set +a

DOMAIN="${DOMAIN:?Set DOMAIN in .env}"
EMAIL="${LETSENCRYPT_EMAIL:?Set LETSENCRYPT_EMAIL in .env}"
STAGING="${LETSENCRYPT_STAGING:-0}"

COMPOSE="docker compose -f docker-compose.yml"
LIVE_DIR="/etc/letsencrypt/live/${DOMAIN}"

STAGING_ARG=""
if [ "$STAGING" = "1" ]; then
    STAGING_ARG="--staging"
    echo "Using the Let's Encrypt staging endpoint."
fi

echo "==> Creating a temporary self-signed certificate"
$COMPOSE run --rm --entrypoint sh certbot -c "
    mkdir -p ${LIVE_DIR} &&
    openssl req -x509 -nodes -newkey rsa:2048 -days 1 \
        -keyout ${LIVE_DIR}/privkey.pem \
        -out ${LIVE_DIR}/fullchain.pem \
        -subj /CN=${DOMAIN} &&
    cp ${LIVE_DIR}/fullchain.pem ${LIVE_DIR}/chain.pem
"

echo "==> Starting Nginx"
$COMPOSE up -d --build nginx

echo "==> Removing the temporary certificate"
$COMPOSE run --rm --entrypoint sh certbot -c "
    rm -rf ${LIVE_DIR} /etc/letsencrypt/archive/${DOMAIN} /etc/letsencrypt/renewal/${DOMAIN}.conf
"

echo "==> Requesting the certificate for ${DOMAIN}"
$COMPOSE run --rm --entrypoint certbot certbot certonly \
    --webroot -w /var/www/certbot \
    --email "$EMAIL" -d "$DOMAIN" \
    --rsa-key-size 4096 --agree-tos --non-interactive \
    $STAGING_ARG

echo "==> Reloading Nginx"
$COMPOSE exec nginx nginx -s reload

echo "Certificate issued for ${DOMAIN}."
