#!/bin/sh
set -eu

# Each Vercel instance owns a private, disposable database.
export DB_CONNECTION=sqlite DB_URL=null DB_DATABASE=/tmp/apex/data/apex.sqlite
export SESSION_DRIVER=database SESSION_CONNECTION=sqlite CACHE_STORE=database
export DB_CACHE_CONNECTION=sqlite DB_CACHE_LOCK_CONNECTION=sqlite
export APEX_DATABASE_UPLOADS=true QUEUE_CONNECTION=sync
if [ -z "${APP_KEY:-}" ]; then
    APP_KEY=$(php -r 'echo "base64:".base64_encode(random_bytes(32));')
    export APP_KEY
fi
if [ -z "${APP_URL:-}" ] && [ -n "${VERCEL_URL:-}" ]; then
    export APP_URL="https://$VERCEL_URL"
fi

for dir in data framework/views framework/cache/data framework/sessions logs; do
    install -d -o www-data -g www-data -m 0750 "$LARAVEL_STORAGE_PATH/$dir"
done
# Only the web server user needs write access to SQLite and its journal.
su -s /bin/sh www-data -c '
    set -eu
    umask 0077
    php artisan migrate --force --no-interaction
    php artisan apex:initialize --no-interaction
'
exec apache2-foreground
