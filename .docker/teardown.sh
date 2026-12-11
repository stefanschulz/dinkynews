#!/usr/bin/env bash
# Remove the local DinkyNews test stack: containers, the stack's own network and both
# named volumes (database + Joomla install). Irreversible for the volumes; rebuild with
# ./setup.sh. The shared dev-proxy network and the images stay.
set -euo pipefail
cd "$(dirname "$0")"

docker compose -f docker-compose.yml down -v --remove-orphans
