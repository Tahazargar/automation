#!/usr/bin/env bash
# Build and deploy the production stack with minimal downtime.
#
# Usage: bash scripts/deploy.sh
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
COMPOSE="docker compose -f docker-compose.yml"

echo "==> Pulling the latest code"
if [ -d .git ]; then
    git pull --ff-only
fi

echo "==> Building images"
$COMPOSE build

echo "==> Starting containers"
$COMPOSE up -d --remove-orphans

echo "==> Running migrations"
$COMPOSE run --rm --no-deps app php artisan migrate --force

echo "==> Syncing crawl services"
$COMPOSE run --rm --no-deps app php artisan crawl:sync-services

echo "==> Restarting Horizon workers"
$COMPOSE exec horizon php artisan horizon:terminate || true

echo "==> Health check"
for _ in $(seq 1 15); do
    if curl -fsSk --resolve "${DOMAIN}:443:127.0.0.1" "https://${DOMAIN}/up" >/dev/null; then
        echo "Deployment healthy: https://${DOMAIN}"
        exit 0
    fi
    sleep 2
done

echo "Health check failed. Inspect logs with: bash scripts/logs.sh" >&2
exit 1
