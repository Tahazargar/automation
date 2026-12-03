#!/usr/bin/env bash
# Follow container logs. Pass service names to narrow the output.
#
# Usage: bash scripts/logs.sh [service ...]
set -euo pipefail

cd "$(dirname "$0")/.."

exec docker compose -f docker-compose.yml logs -f --tail=200 "$@"
