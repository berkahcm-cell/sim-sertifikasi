#!/bin/sh

set -eu

cd /var/www/html

mkdir -p \
    bootstrap/cache \
    storage/app/private \
    storage/app/public \
    storage/app/backups \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true
chmod 0770 storage/app/backups 2>/dev/null || true

if [ ! -f vendor/autoload.php ] && command -v composer >/dev/null 2>&1; then
    echo "[entrypoint] Installing Composer dependencies..."
    composer install --no-interaction --prefer-dist --no-progress
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] Waiting for PostgreSQL at ${DB_HOST:-postgres}:${DB_PORT:-5432}..."

    attempt=0
    max_attempts="${DB_WAIT_ATTEMPTS:-30}"

    until php -r '
        try {
            $dsn = sprintf(
                "pgsql:host=%s;port=%s;dbname=%s",
                getenv("DB_HOST") ?: "postgres",
                getenv("DB_PORT") ?: "5432",
                getenv("DB_DATABASE") ?: "sim_serti_komsindo"
            );
            new PDO($dsn, getenv("DB_USERNAME") ?: "sim_serti_user", getenv("DB_PASSWORD") ?: "");
        } catch (Throwable $e) {
            fwrite(STDERR, $e->getMessage().PHP_EOL);
            exit(1);
        }
    '; do
        attempt=$((attempt + 1))

        if [ "$attempt" -ge "$max_attempts" ]; then
            echo "[entrypoint] PostgreSQL did not become ready in time." >&2
            exit 1
        fi

        sleep 2
    done

    echo "[entrypoint] Running database migrations..."
    su-exec www-data php artisan optimize:clear --except=cache
    su-exec www-data php artisan migrate --force --no-interaction
fi

if [ "${APP_ENV:-production}" = "production" ] && [ "${APP_DEBUG:-false}" != "true" ]; then
    echo "[entrypoint] Caching Laravel configuration for production..."
    su-exec www-data php artisan config:cache
    su-exec www-data php artisan route:cache
    su-exec www-data php artisan view:cache
fi

exec "$@"
