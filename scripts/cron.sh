#!/usr/bin/env bash
# Laravel scheduler entry point for hosts whose cron UI rejects shell redirects (Hostinger hPanel).
# Cron command: /bin/bash /home/<user>/domains/<domain>/<app-dir>/scripts/cron.sh
# Override the PHP binary with TAPFLOWER_PHP if needed. Output is discarded; errors go to storage/logs/cron-errors.log.
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PHP="${TAPFLOWER_PHP:-/opt/alt/php84/usr/bin/php}"
cd "$APP_DIR" || exit 1
"$PHP" artisan schedule:run >/dev/null 2>>storage/logs/cron-errors.log
