#!/usr/bin/env bash
set -e

as_www_data=(env HOME=/tmp setpriv --reuid=www-data --regid=www-data --init-groups)

# Fill in what a new or older storage volume is missing.
cp -r --update=none /opt/storage/. storage/
chown -R www-data:www-data storage

"${as_www_data[@]}" php artisan migrate --force
"${as_www_data[@]}" php artisan optimize

"${as_www_data[@]}" php artisan horizon &
"${as_www_data[@]}" php artisan schedule:work &
php-fpm &
nginx -g 'daemon off;' &

# Stop when any of them stops, so that Docker restarts the container.
trap 'exit 0' TERM INT
trap 'kill $(jobs -p) 2>/dev/null; wait' EXIT
wait -n
