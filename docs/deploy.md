# Deploying to Hostinger (shared hosting)

Staging: `tap-staging.marketingsunflower.com`. Production: `tap.marketingsunflower.com`.
Never commit credentials; SSH/DB secrets live outside the repo.

## One-time setup (per environment)

1. hPanel: set PHP to 8.4+ (the lockfile requires >= 8.4.1; the default CLI is 8.2). Web: add `AddHandler application/x-httpd-php84 .php` as the first line of `public/.htaccess` ON THE SERVER (host-specific, not committed). CLI/cron: use `/opt/alt/php84/usr/bin/php`; enable SSH. Create the subdomain and a MySQL database + user.
2. Point the subdomain's document root at the app's `public/` directory (hPanel → Domains → Subdomains → edit document root, e.g. `~/domains/marketingsunflower.com/tap-staging/public`). If the root can't be changed, deploy the app one level up and symlink `public_html` to `public/`.
3. SSH in, clone the repo (deploy key or HTTPS token) into the directory above `public/`:
   ```sh
   git clone git@github.com:lplimbos/TapFlower.git tap-staging
   cd tap-staging
   composer install --no-dev --optimize-autoloader
   cp .env.example .env && php artisan key:generate   # use the PHP 8.4 binary on the host
   ```
4. Edit `.env` on the server: `APP_ENV=staging`, `APP_DEBUG=false`, `APP_URL`, `DB_CONNECTION=mysql` with `DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD`, `TAPFLOWER_IP_SALT` (random string; if left empty it falls back to `APP_KEY`, and hashing refuses to run with no salt at all), `QUEUE_CONNECTION=database`.
5. `php artisan migrate --force && php artisan db:seed --force && php artisan storage:link`
6. Cron (hPanel → Advanced → Cron Jobs, every minute):
   ```
   * * * * * /bin/bash /home/<user>/domains/marketingsunflower.com/<app-dir>/scripts/cron.sh
   ```
   `scripts/cron.sh` runs `schedule:run` under the PHP 8.4 binary (`/opt/alt/php84/usr/bin/php`; the default `php` on the host is 8.2 and will not work) and writes errors to `storage/logs/cron-errors.log`. hPanel's cron field rejects `>` and `&`, which is why the redirect lives in the script.

There are no long-running workers: queued work is processed by the scheduler (`queue:work --stop-when-empty`, added when the first queued job exists).

## Each release

Staging has no `.git` and no GitHub access; it is released by uploading `git archive` over SSH. From a clean checkout of the branch to ship:

```sh
SSH_KEY=/path/to/deploy_key scripts/release-staging.sh
```

The script uploads tracked files (the server's `.env`, `vendor/` and `storage/` are untouched), re-applies the server-only `AddHandler application/x-httpd-php84 .php` line to `public/.htaccess` (the upload overwrites it; without it the site falls back to PHP 8.3 and the lockfile check fails), then runs `composer install --no-dev`, `migrate --force` and the caches with PHP 8.4. Host, port and paths can be overridden with `STAGING_SSH`, `STAGING_SSH_PORT`, `STAGING_DIR`, `STAGING_PHP`.

For a git-clone based host (e.g. production), instead: `git pull --ff-only`, `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, then the three `*:cache` commands, all with PHP 8.4.

## Verifying

- `https://tap-staging.marketingsunflower.com/tunaazul` shows the Tuna Azul placeholder.
- `storage/logs/scheduler-heartbeat.log` gains one line per minute (`tapflower:heartbeat`).

## Staging notes (Hostinger)

- Staging app lives in `~/domains/marketingsunflower.com/tapflower-staging/` (outside `public_html`); `public_html/tap/staging` is a symlink to its `public/`. Symlinks are followed by the host.
- `crontab` is not available over SSH. Add the cron in hPanel -> Cron Jobs (every minute):
  `/bin/bash /home/u304710597/domains/marketingsunflower.com/tapflower-staging/scripts/cron.sh` (hPanel rejects `>` and `&`, so use the script, not an inline redirect)
- `public_html` is a git checkout of the marketing site with `tap/` untracked: `git clean -fd` there would delete `tap/staging`.
- Non-production environments emit `noindex,nofollow`.
