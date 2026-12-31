#!/bin/sh
# Runs the command as the owner of the mounted checkout, so files it writes there
# belong to you. In rootless Podman your user is root inside the container: stay root.
set -eu
owner=$(stat -c %u:%g /app)
mkdir -p "$HOME"
# New volumes belong to root. So do the empty folders that Docker adds to the
# checkout to mount them on, which only show through /checkout.
for dir in "$HOME" /packages /app/node_modules /app/vendor /checkout/node_modules /checkout/vendor; do
  if [ -d "$dir" ] && [ "$(stat -c %u:%g "$dir")" = 0:0 ]; then chown "$owner" "$dir" 2>/dev/null || true; fi
done
# The key for local sessions, made once. compose.yaml empties APP_KEY only for the app.
if [ "${APP_KEY-unset}" = "" ]; then
  key=/app/storage/dev.key
  [ -s "$key" ] || php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$key"
  chown "$owner" "$key" 2>/dev/null || true
  APP_KEY=$(cat "$key")
  export APP_KEY
fi
[ "$owner" = 0:0 ] || set -- setpriv --reuid "${owner%:*}" --regid "${owner#*:}" --clear-groups "$@"
exec "$@"
