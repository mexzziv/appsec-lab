#!/bin/sh
set -e
cd /app
if [ ! -f storage/lab/lab.sqlite ] || [ "$1" = "init" ]; then
  touch storage/lab/lab.sqlite
  php artisan migrate:fresh --seed --force
fi
[ "$1" = "init" ] && exit 0
exec "$@"
