#!/usr/bin/env bash
# Run the test suite on the Hostinger server under PHP 8.4, in a throwaway folder
# (~/tapflower-ci, never the staging or live site). Uses the committed HEAD.
#
#   SSH_CONFIG=.deploy/ssh_config scripts/test-on-server.sh [phpunit filter]
#
# .deploy/ssh_config defines host "tf" (see docs/deploy.md); .deploy/ is git-ignored.
set -euo pipefail
cd "$(dirname "$0")/.."
SSH_CONFIG="${SSH_CONFIG:-.deploy/ssh_config}"
HOST="${HOST:-tf}"
FILTER="${1:-}"

git archive --format=tar HEAD | ssh -F "$SSH_CONFIG" "$HOST" "
  set -e
  export PATH=/opt/alt/php84/usr/bin:\$PATH COMPOSER_NO_INTERACTION=1
  CI=\$HOME/tapflower-ci
  mkdir -p \$CI && find \$CI -mindepth 1 -maxdepth 1 ! -name vendor -exec rm -rf {} +
  tar -x -C \$CI && cd \$CI
  php /usr/local/bin/composer install --no-progress --prefer-dist --quiet
  [ -f .env ] || { cp .env.example .env; php artisan key:generate --force --quiet; }
  php artisan test --compact ${FILTER:+--filter=$FILTER}
"
