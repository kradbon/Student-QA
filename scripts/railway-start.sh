#!/bin/sh
set -eu

export APP_ENV=production APP_DEBUG=false SESSION_SECURE_COOKIE=true
export TRUSTED_PROXIES="${TRUSTED_PROXIES:-*}"
export SESSION_DRIVER=database CACHE_STORE=file QUEUE_CONNECTION=sync
export DB_CONNECTION="${APEX_DB_CONNECTION:-sqlite}"
export APEX_STORAGE="${RAILWAY_VOLUME_MOUNT_PATH:-$PWD/storage/app}"
mkdir -p bootstrap/cache "$APEX_STORAGE/private" "$APEX_STORAGE/public" storage/framework/cache/data storage/framework/sessions storage/framework/views
if [ "$DB_CONNECTION" = sqlite ]; then
    export DB_URL=null
    export DB_DATABASE="$APEX_STORAGE/student-qa.sqlite"
    if [ ! -f "$DB_DATABASE" ]; then
        touch "$DB_DATABASE"
    fi
fi
php artisan config:clear
php artisan migrate --force --no-interaction
php artisan apex:initialize
if [ ! -e public/storage ]; then
    php artisan storage:link
fi
exec php artisan serve --host 0.0.0.0 --port "$PORT"
