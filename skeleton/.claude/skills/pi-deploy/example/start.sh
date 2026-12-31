#!/bin/sh
# Runs inside the container each time it starts.
set -e

if [ -s storage/app.sqlite ]; then
    php ignite backup
fi
php ignite migrate
php ignite check || echo "Starting anyway, but fix the problems above."

exec frankenphp run --config Caddyfile --adapter caddyfile
