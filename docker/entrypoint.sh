#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Wait for the database to accept TCP connections (best-effort; Coolify wires
# DB_HOST/DB_PORT through env). Skip for sqlite or if vars are missing.
wait_for_db() {
    local host="${DB_HOST:-}"
    local port="${DB_PORT:-}"
    local conn="${DB_CONNECTION:-}"

    if [ -z "$host" ] || [ -z "$port" ] || [ "$conn" = "sqlite" ]; then
        return 0
    fi

    echo "[entrypoint] waiting for ${conn} at ${host}:${port}..."
    local i=0
    until php -r "exit(@fsockopen('${host}', ${port}) ? 0 : 1);" >/dev/null 2>&1; do
        i=$((i + 1))
        if [ "$i" -ge 60 ]; then
            echo "[entrypoint] database not reachable after 60s — continuing anyway" >&2
            return 0
        fi
        sleep 1
    done
    echo "[entrypoint] database is reachable"
}

# Ensure runtime directories exist with correct ownership (Coolify volume mounts
# may have wiped them).
mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chown -R app:app storage bootstrap/cache || true

# Skip Laravel bootstrap entirely if APP_KEY isn't set yet (first build before
# env is wired), so the container can still come up for inspection.
if [ -n "${APP_KEY:-}" ]; then
    # ROOTZ currently runs with no database at all: the landing page is static
    # and a test asserts it issues zero queries. DB_CONNECTION is still declared
    # (sqlite) because Laravel wants a default driver, but nothing ever connects
    # to it and there are no tables to migrate. Running `migrate` in that state
    # logs a connection error on every single boot -- non-fatal, but noise that
    # trains you to ignore entrypoint errors. Gate it on a real database being
    # configured instead. Attaching a Postgres resource in Coolify sets DB_HOST,
    # which switches migrations back on with no image change.
    if [ -n "${DB_HOST:-}" ] && [ "${DB_CONNECTION:-}" != "sqlite" ]; then
        wait_for_db

        echo "[entrypoint] running migrations..."
        php artisan migrate --force --no-interaction \
            || echo "[entrypoint] MIGRATIONS FAILED — continuing, but the demo may be broken" >&2

        # First boot only; after that the nightly schedule keeps it fresh. The
        # landing page needs no database, so failing here must not stop it.
        if [ "${DEMO_ENABLED:-}" = "true" ] || [ "${DEMO_PUBLIC_BATCH:-}" = "true" ]; then
            echo "[entrypoint] seeding demo data if empty..."
            php artisan demo:reset --if-empty --no-interaction \
                || echo "[entrypoint] DEMO SEED FAILED — continuing" >&2
        fi
    else
        echo "[entrypoint] no database configured — skipping migrations"
    fi

    echo "[entrypoint] linking storage..."
    php artisan storage:link --force >/dev/null 2>&1 || true

    echo "[entrypoint] caching config/routes/views..."
    # Non-fatal: a cache-build failure (e.g. an un-serializable route) must
    # degrade to "running but uncached" rather than crashing the container and
    # taking the whole site down (set -e would otherwise abort the entrypoint).
    php artisan config:cache || echo "[entrypoint] config:cache failed — continuing uncached" >&2
    php artisan route:cache || echo "[entrypoint] route:cache failed — continuing uncached" >&2
    php artisan view:cache || echo "[entrypoint] view:cache failed — continuing uncached" >&2
    php artisan event:cache >/dev/null 2>&1 || true
else
    echo "[entrypoint] ============================================================" >&2
    echo "[entrypoint] APP_KEY is not set — skipping cache build." >&2
    echo "[entrypoint] The container will start but the app will return HTTP 500." >&2
    echo "[entrypoint] Generate a key with:" >&2
    echo "[entrypoint]   php artisan key:generate --show" >&2
    echo "[entrypoint] then set APP_KEY in the environment before starting again." >&2
    echo "[entrypoint] ============================================================" >&2
fi

echo "[entrypoint] starting supervisord"
exec "$@"
