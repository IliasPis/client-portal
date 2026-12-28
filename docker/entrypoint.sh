#!/bin/sh
set -e

# The settings are known only when the container starts, so they are cached
# here and not while the image is built.
php artisan optimize --quiet

exec "$@"
