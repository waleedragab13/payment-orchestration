#!/bin/sh

set -eu

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# The source tree is bind-mounted for local development. Make Laravel's
# runtime directories writable without changing ownership of the source tree.
chmod -R a+rwX storage bootstrap/cache

# Passport's signing keys must remain private. The runtime-directory chmod above
# intentionally makes bind-mounted files writable, so restore the stricter mode
# for any keys that already exist. PHP-FPM workers run as www-data, so keep
# the file owned by root while granting only that group read access.
for key in storage/oauth-private.key storage/oauth-public.key; do
    if [ -f "$key" ]; then
        chown root:www-data "$key"
        chmod 660 "$key"
    fi
done

exec "$@"
