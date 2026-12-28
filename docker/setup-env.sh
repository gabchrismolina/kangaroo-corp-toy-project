#!/bin/sh
# Adds random local secrets for the Docker sites to .env, which Git ignores.
# Safe to re-run: values that are already set are kept.
set -eu
cd "$(dirname "$0")/.."
umask 077
touch .env

# Start on a new line if the file doesn't end with one.
[ -z "$(tail -c 1 .env)" ] || echo >> .env

add() {
    grep -q "^$1=." .env || echo "$1=$2" >> .env
}

add DOCKER_APP_KEY "base64:$(openssl rand -base64 32)"
add DOCKER_DB_PASSWORD "$(openssl rand -hex 16)"
add DOCKER_DB_ROOT_PASSWORD "$(openssl rand -hex 16)"
add DOCKER_MEILI_KEY "$(openssl rand -hex 16)"

echo "Docker secrets are ready in .env"
