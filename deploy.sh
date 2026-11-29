#!/bin/sh
set -eu
cd "$(dirname "$0")"

docker_env_file="${DOCKER_ENV_FILE:-.env}"
if [ ! -f "$docker_env_file" ]; then
    echo "Create $docker_env_file from .env.example and set APP_KEY first." >&2
    exit 1
fi
if ! grep -Eq '^APP_KEY=base64:.+' "$docker_env_file"; then
    echo "Set APP_KEY in $docker_env_file before deployment." >&2
    exit 1
fi

docker compose build --pull
docker compose run --rm --no-deps app php artisan migrate --force
docker compose up -d --wait --wait-timeout 120
