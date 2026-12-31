#!/bin/sh
# compose.yaml runs this for `test` and `e2e`. It works on a copy and on databases of
# its own, so nothing in the checkout or in the running app's data changes.
# Changes that are not committed yet are tested too.
set -eu
mode=$1
shift
mkdir /tmp/work
# Without the ignored files and any settings file with real keys. An empty repository of its
# own reads .gitignore, because in a git worktree the real one is outside the mounted folder.
git init --quiet /tmp/list
(cd /app && git --git-dir=/tmp/list/.git --work-tree=/app ls-files -z --others --exclude-standard -x '.env*' -x '!.env.example' -x '!.env.testing' | tar -c --null -T - --ignore-failed-read) | tar -x -C /tmp/work
cd /tmp/work
export DB_DATABASE="throughline_$mode" PGPASSWORD="$DB_PASSWORD"
psql() { command psql --quiet --host "$DB_HOST" --username "$DB_USERNAME" --dbname postgres --command "$1"; }
psql "DROP DATABASE IF EXISTS $DB_DATABASE WITH (FORCE)"
psql "CREATE DATABASE $DB_DATABASE"
set -x
composer install --no-interaction --prefer-dist --no-progress --quiet
npm ci --no-audit --loglevel=error

php artisan ziggy:generate
npm run build
if [ "$mode" = test ]; then exec vendor/bin/phpunit "$@"; fi

php artisan migrate --seed --force
php artisan serve --no-reload --port=8000 > /tmp/server.log 2> /tmp/server.err &
exec npx playwright test --reporter=list "$@"
