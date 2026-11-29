#!/bin/sh
set -eu

cd /var/www
mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [ "${DB_CONNECTION:-sqlite}" = sqlite ]; then
    database_path="${DB_DATABASE:-/var/www/storage/app/database.sqlite}"
    if [ "$database_path" != ':memory:' ] && [ ! -f "$database_path" ]; then
        mkdir -p "$(dirname "$database_path")"
        touch "$database_path"
    fi
fi

chown -R www-data:www-data storage bootstrap/cache
exec docker-php-entrypoint "$@"
