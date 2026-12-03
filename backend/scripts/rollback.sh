#!/usr/bin/env bash
# Roll the application back to a previous git revision.
#
# Usage: bash scripts/rollback.sh [git-ref]   (default: HEAD~1)
#
# Database migrations are NOT reverted automatically: review them before
# rolling back across a release that changed the schema.
set -euo pipefail

cd "$(dirname "$0")/.."

REF="${1:-HEAD~1}"
COMPOSE="docker compose -f docker-compose.yml"

if [ ! -d .git ]; then
    echo "Not a git checkout; cannot roll back by revision." >&2
    exit 1
fi

echo "==> Fetching revisions"
git fetch --all --tags --prune

echo "==> Checking out ${REF}"
git checkout --detach "$REF"

echo "==> Rebuilding images"
$COMPOSE build

echo "==> Restarting containers"
$COMPOSE up -d --remove-orphans

echo "==> Restarting Horizon workers"
$COMPOSE exec horizon php artisan horizon:terminate || true

echo "Rolled back to ${REF}."
