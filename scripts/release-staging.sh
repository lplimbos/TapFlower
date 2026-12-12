#!/usr/bin/env bash
# Release the current git HEAD to Hostinger staging (no GitHub access needed on the server).
# Usage: SSH_KEY=/path/to/key scripts/release-staging.sh   (run from a clean checkout of the branch to ship)
# First use: add the host key to known_hosts (ssh once manually) - the script keeps strict host checking.
set -euo pipefail

HOST="${STAGING_SSH:-u304710597@82.198.236.22}"
PORT="${STAGING_SSH_PORT:-65002}"
DIR="${STAGING_DIR:-domains/marketingsunflower.com/tapflower-staging}"
PHP="${STAGING_PHP:-/opt/alt/php84/usr/bin/php}"
SSH=(ssh -p "$PORT" ${SSH_KEY:+-i "$SSH_KEY"} "$HOST")

# 1. Upload tracked files only. .env, vendor/ and storage/ already on the server are left alone.
git archive HEAD | "${SSH[@]}" "mkdir -p $DIR && tar -x -C $DIR"
#    Files deleted from the repo stay on the server (tar only adds), so remove the ones that matter here:
#    robots.txt is a route since 2026-12-05 (staging disallows everything); a stale file would win over it.
"${SSH[@]}" "rm -f $DIR/public/robots.txt"

# 2. Re-apply the host-specific PHP 8.4 handler (the upload overwrites public/.htaccess).
#    Without it the web server runs PHP 8.3 and the lockfile check fails.
"${SSH[@]}" "cd $DIR && grep -q php84 public/.htaccess || sed -i '1i AddHandler application/x-httpd-php84 .php' public/.htaccess"

# 3. Dependencies, migrations, caches.
"${SSH[@]}" "cd $DIR && $PHP \$(command -v composer) install --no-dev --optimize-autoloader && $PHP artisan migrate --force && { [ -e public/storage ] || $PHP artisan storage:link; } && $PHP artisan config:cache && $PHP artisan route:cache && $PHP artisan view:cache && $PHP artisan tap:assets"
