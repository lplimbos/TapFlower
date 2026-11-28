#!/usr/bin/env bash
# Run the test suite on the Hostinger server under PHP 8.4, in a throwaway folder
# (~/tapflower-ci, never the staging or live site). Uses the committed HEAD.
#
#   scripts/test-on-server.sh [phpunit filter]
#
# Needs an SSH host "tf" (see CLAUDE.md "How to work here"). Set SSH_CONFIG to use another
# ssh config file instead of ~/.ssh/config.
set -euo pipefail
cd "$(dirname "$0")/.."
SSH_CONFIG="${SSH_CONFIG:-}"
HOST="${HOST:-tf}"
FILTER="${1:-}"

git archive --format=tar HEAD | ssh ${SSH_CONFIG:+-F "$SSH_CONFIG"} "$HOST" "
  set -e
  export PATH=/opt/alt/php84/usr/bin:\$PATH COMPOSER_NO_INTERACTION=1
  CI=\$HOME/tapflower-ci
  mkdir -p \$CI && find \$CI -mindepth 1 -maxdepth 1 ! -name vendor -exec rm -rf {} +
  tar -x -C \$CI && cd \$CI
  php /usr/local/bin/composer install --no-progress --prefer-dist --quiet
  [ -f .env ] || { cp .env.example .env; php artisan key:generate --force --quiet; }
  php -d display_errors=stderr artisan test --compact ${FILTER:+--filter=$FILTER}  # fatals would otherwise exit 255 silently
"
