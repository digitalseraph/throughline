#!/bin/sh
# compose.yaml runs this: packages, database, then the app with live reload.
set -eu
composer install --no-interaction --prefer-dist --no-progress --quiet
stamp=node_modules/.installed
now=$(cat package.json package-lock.json | sha256sum; node --version)
if [ "$(cat "$stamp" 2>/dev/null)" != "$now" ]; then
  echo "Installing packages (only when they change)"
  npm ci --no-audit --loglevel=error
  echo "$now" > "$stamp"
fi
php artisan migrate --force
php artisan db:seed --class=LocalSampleSeeder --force # only into a database without users

# --no-reload: otherwise `serve` drops the settings of compose.yaml and reads .env.
# PHP files still reload, except in the queue worker: queue:listen starts anew for each job.
exec npx concurrently --kill-others --names server,queue,vite,reverb \
  "php artisan serve --no-reload --host=0.0.0.0 --port=8000" \
  "php artisan queue:listen --tries=1 --timeout=300" \
  "npx vite --config docker/vite.config.mjs" \
  "php artisan reverb:start --host=0.0.0.0 --port=8080"
