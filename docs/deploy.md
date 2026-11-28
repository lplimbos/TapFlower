# Deploying to Hostinger (shared hosting)

Staging: `tap-staging.marketingsunflower.com`. Production: `tap.marketingsunflower.com`.
Never commit credentials; SSH/DB secrets live outside the repo.

## One-time setup (per environment)

1. hPanel: set PHP to 8.3+ for the domain; enable SSH. Create the subdomain and a MySQL database + user.
2. Point the subdomain's document root at the app's `public/` directory (hPanel → Domains → Subdomains → edit document root, e.g. `~/domains/marketingsunflower.com/tap-staging/public`). If the root can't be changed, deploy the app one level up and symlink `public_html` to `public/`.
3. SSH in, clone the repo (deploy key or HTTPS token) into the directory above `public/`:
   ```sh
   git clone git@github.com:lplimbos/TapFlower.git tap-staging
   cd tap-staging
   composer install --no-dev --optimize-autoloader
   cp .env.example .env && php artisan key:generate
   ```
4. Edit `.env` on the server: `APP_ENV=staging`, `APP_DEBUG=false`, `APP_URL`, `DB_CONNECTION=mysql` with `DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD`, `TAPFLOWER_IP_SALT` (random string), `QUEUE_CONNECTION=database`.
5. `php artisan migrate --force && php artisan db:seed --force && php artisan storage:link`
6. Cron (hPanel → Advanced → Cron Jobs, every minute):
   ```
   * * * * * cd /home/<user>/domains/marketingsunflower.com/tap-staging && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
   ```
   Use the PHP binary path matching the version selected in hPanel.

There are no long-running workers: queued work is processed by the scheduler (`queue:work --stop-when-empty`, added when the first queued job exists).

## Each release

```sh
cd tap-staging && git pull --ff-only
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## Verifying

- `https://tap-staging.marketingsunflower.com/tunaazul` shows the Tuna Azul placeholder.
- `storage/logs/scheduler-heartbeat.log` gains one line per minute (`tapflower:heartbeat`).
