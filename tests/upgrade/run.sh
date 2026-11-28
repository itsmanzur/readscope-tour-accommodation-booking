#!/usr/bin/env bash
# Upgrade regression test: install an old release from WordPress.org, fill it with data, replace it in place
# with the current build (the way a WordPress update does, no deactivation), then check nothing was lost.
#
#   DB_HOST=127.0.0.1 DB_USER=root DB_PASSWORD=root bash tests/upgrade/run.sh 1.0.0
#
# Env: DB_HOST, DB_USER, DB_PASSWORD, DB_NAME (dropped and recreated!), PHP (default php), PORT (8090),
#      WP_CORE (a WordPress folder to copy instead of downloading), WORK_DIR (default $RUNNER_TEMP or /tmp/readscope-upgrade).
set -euo pipefail

FROM="${1:?Usage: run.sh <old version, e.g. 1.0.0>}"
SLUG="the-readscope-tour-and-accommodation-booking"
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
PHP="${PHP:-php}"
PORT="${PORT:-8090}"
URL="http://127.0.0.1:${PORT}"
WORK="${WORK_DIR:-${RUNNER_TEMP:-${TMPDIR:-/tmp}}/readscope-upgrade}"
SITE="$WORK/site"
export DB_NAME="${DB_NAME:-readscope_upgrade}"

rm -rf "$WORK"
mkdir -p "$WORK"

echo "== WordPress"
if [ -n "${WP_CORE:-}" ]; then
  mkdir -p "$SITE"
  (cd "$WP_CORE" && tar cf - --exclude=./wp-config.php --exclude=./wp-content/plugins --exclude=./wp-content/uploads --exclude=./wp-content/debug.log --exclude='./*.txt' --exclude='./*.php.bak' .) | (cd "$SITE" && tar xf -)
  mkdir -p "$SITE/wp-content/plugins"
else
  curl -sSfL -o "$WORK/wp.zip" https://wordpress.org/latest.zip
  unzip -q "$WORK/wp.zip" -d "$WORK"
  mv "$WORK/wordpress" "$SITE"
fi
"$PHP" "$ROOT/tests/upgrade/wp.php" "$SITE" install "$URL"

echo "== Install $FROM from WordPress.org"
curl -sSfL -o "$WORK/old.zip" "https://downloads.wordpress.org/plugin/${SLUG}.${FROM}.zip"
unzip -q "$WORK/old.zip" -d "$SITE/wp-content/plugins"
"$PHP" "$ROOT/tests/upgrade/wp.php" "$SITE" activate "$SLUG/$SLUG.php"

echo "== Seed data with $FROM"
"$PHP" "$ROOT/tests/upgrade/wp.php" "$SITE" eval-file "$ROOT/tests/upgrade/seed-old.php" "$WORK/snapshot.json"

echo "== Replace with the current build"
(cd "$ROOT" && "$PHP" bin/build-package.php >/dev/null)
rm -rf "$SITE/wp-content/plugins/$SLUG"
unzip -q "$ROOT/dist/$SLUG.zip" -d "$SITE/wp-content/plugins"
rm -f "$SITE/wp-content/debug.log"

"$PHP" -S "127.0.0.1:${PORT}" -t "$SITE" >"$WORK/server.log" 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null || true' EXIT
for _ in $(seq 1 30); do curl -s -o /dev/null "$URL/" && break; sleep 1; done

echo "== First request after the update"
code=$(curl -s -o "$WORK/home.html" -w '%{http_code}' "$URL/")
echo "Home page: HTTP $code"
[ "$code" = "200" ] || { echo "::error::Home page returned HTTP $code after the upgrade"; exit 1; }
if grep -qE "critical error|Fatal error" "$WORK/home.html"; then echo "::error::Home page shows a PHP error after the upgrade"; exit 1; fi
echo "== First dashboard visit (runs pending database upgrades)"
"$PHP" "$ROOT/tests/upgrade/wp.php" "$SITE" admin-visit

echo "== Verify"
status=0
"$PHP" "$ROOT/tests/upgrade/wp.php" "$SITE" eval-file "$ROOT/tests/upgrade/verify.php" "$WORK/snapshot.json" || status=1

if [ "${FROM#1.0.}" != "$FROM" ]; then
  echo "== 1.0.x rename checks"
  "$PHP" "$ROOT/tests/manual/upgrade_from_1_0_x.php" "$SITE/wp-load.php" || status=1
fi

echo "== PHP errors from the plugin after the update"
if [ -f "$SITE/wp-content/debug.log" ] && grep -E "PHP (Fatal|Warning|Notice|Deprecated|Parse)" "$SITE/wp-content/debug.log" | grep -q "$SLUG"; then
  grep -E "PHP (Fatal|Warning|Notice|Deprecated|Parse)" "$SITE/wp-content/debug.log" | grep "$SLUG" | head -20
  echo "::error::The plugin logged PHP errors after the upgrade"
  status=1
else
  echo "none"
fi

exit $status
