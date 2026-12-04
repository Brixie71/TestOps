#!/bin/sh
set -eu

# Bake configuration and compiled views at container start, once the runtime
# environment is present. Route caching is intentionally skipped: the root
# route is a closure and cannot be serialized. Worker and scheduler containers
# set SKIP_STARTUP_CACHE=1 so only the app container writes to the shared
# storage volume during startup.
if [ "${SKIP_STARTUP_CACHE:-0}" != "1" ]; then
    php artisan config:cache
    php artisan view:cache
fi

exec "$@"
