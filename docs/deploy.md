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
4. Edit `.env` on the server: `APP_ENV=staging`, `APP_DEBUG=false`, `APP_URL`, `DB_CONNECTION=mysql` with `DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD`, `TAPFLOWER_IP_SALT` (random string; if left empty it falls back to `APP_KEY`, and hashing refuses to run with no salt at all), `QUEUE_CONNECTION=database`, `TAPFLOWER_ADMIN_KEY` (random, 16+ characters; enables `/admin`). Leave `TAPFLOWER_CARD_URL` empty: cards always point at the production domain, even when created on staging.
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

## Cards (print runs and check)

- Admin pages: sign in at `https://<host>/entrar` (email + password, then a 6-digit code by email on a device that isn't trusted yet). `https://<host>/admin?key=<TAPFLOWER_ADMIN_KEY>` still works for the super-admin, also followed by the emailed code. Signed out, every `/admin` URL redirects to `/entrar`; a wrong key is a 404. Sessions end 12 h after sign-in. Mail (SMTP) must work, or nobody can sign in on a new device.
- `/admin/tarjetas`: create a batch (restaurant + quantity) and download its zip for the print shop. Same thing from SSH: `php artisan tapflower:cards tunaazul 50` (files land in `storage/app/private/cards/<batch>/`; `tapflower:cards:export <batch>` rewrites them).
- The zip holds `qr/<CODE>.svg`, `imprenta.csv` (code, QR file, QR URL), `chips.csv` (code, chip URL), `hoja-de-prueba.html` and `LEEME.txt` with print-shop instructions.
- Chip URL: `<card domain>/c/<CODE>?n`; QR: `<card domain>/c/<CODE>?q`. Cards are created at the restaurant with no waiter (they open its default page).
- `/admin/revisar`: card check before hand-over. Chrome on Android can scan the QR, read, write and lock the chip (Web NFC); other browsers can paste the URLs. A card is marked checked only when chip, QR and printed code all match.
- Because cards point at the production domain, a chip tap or QR scan only opens the new app after go-live. The check page works on staging regardless (it reads the URLs, it doesn't follow them).

## Tap page and branches (WP3)

- `/{slug}` (e.g. `/tunaazul`) opens the restaurant's default branch; `/c/{code}` opens the card's branch (or the default). `/privacidad` is the aviso de privacidad (ES/EN).
- Restaurant content starts from `database/seed-data/<slug>.php`. `php artisan db:seed --force` only creates restaurants that don't exist yet; existing ones belong to the admin pages and are left alone. To re-apply a seed file on purpose: `TAPFLOWER_SEED_OVERWRITE=true php artisan db:seed --force` (overwrites admin edits to that restaurant's content).
- A branch without its own review links shows the default branch's links, so adding a branch's Google/Tripadvisor links later is a data change only.
- Brand images are self-hosted in `public/brand/<slug>/` (Tuna Azul: mural, colour logo and sea line-art from the new web menu, compressed). Fonts come from Google Fonts, loaded without blocking the first paint.
- Staging was seeded in WP1 with three placeholder waiters and cards. They were deactivated (waiters `active=0`, cards `disabled`), not deleted, when WP3 was released. Production starts clean.

## Survey and "tell the manager" (WP4)

- Per restaurant, `survey_settings` = `{"mode": "off|percent|rotate|full", "percent": 0-100, "comment": bool}`. Tuna Azul: `rotate` (one question per visit, round robin: the ratings, the yes/no and the two "pick one" questions share one rotation, owner request 2026-12-22); no comment box. In `full` and `percent` the `followup` questions come together as an optional step after the main ones.
- Questions are per restaurant (`survey_questions.group`: `main`, `followup`, `comment`; types `rating`, `yesno`, `choice` with an optional free-text "Otro", `text`). Tuna Azul's are in `database/seed-data/tunaazul.php`; removing one there deactivates it (past answers keep it).
- Answers go to `survey_answers` (restaurant, branch, card and the waiter holding the card at tap time); "Avisar al gerente directamente" messages go to `manager_messages`. Alert emails for both come with WP5.
- Diner routes (`/{slug}`, `/c/{code}`, `/privacidad`, `/s/*`) run without session or CSRF cookies; the page carries an encrypted visit token (12 h) instead. Rate limits per hashed IP: 60 answer posts and 5 manager messages per 10 minutes.
- No review gating: the answer endpoint returns the same `{"ok": true}` whatever the score, and nothing on the page reacts to answers. `tests/Feature/SurveyTest.php` checks this.

## Tracking and alerts (WP5)

- Events (`events` table): `tap` (chip: `?n`, or a card link with no marker, since some chips were locked without it), `scan` (QR, `?q`), `visit` (`/{slug}`; before the 2026-12-23 change also card links with no marker), and `click` (`target` = `menu`, `review:google`, `social:instagram`, `directions:<branch>`, `call:<branch>`, `wifi`, `manager_open`). Each carries restaurant, branch, card, the waiter holding the card at tap time, a visit id (`session_token`, shared with that visit's survey answers) and a coarse device type. Survey answers stay in `survey_answers`, manager messages in `manager_messages`.
- Not counted: bots and link previews (WhatsApp, Facebook, Google, scripts, empty user agent) and browser prefetches. They still get the page, without a survey.
- Duplicates: the same phone (salted hash of IP + browser) opening the same card or link again within 60 s is one event; repeated clicks on the same link within 10 s are one click.
- Clicks are sent with `navigator.sendBeacon` to `POST /s/event`; links stay direct.
- Alerts: any 1–2 rating or any "Avisar al gerente" message queues an alert. `tapflower:send-alerts` (scheduler, every minute) waits 3 minutes, then sends ONE email per diner visit with the low ratings, messages, waiter, branch, card and the visit's other answers. A rating raised in the meantime is not reported. A "No" to the waiter-introduction question is not an alert. Failed sends retry up to 5 times; see `alerts.status/error`.
- Recipient: the restaurant's `alert_email`, else `TAPFLOWER_ALERT_EMAIL`. If the diner left an email, replying to the alert goes to them.
- Mail: staging and production send through `donotreply@marketingsunflower.com` (`MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, `MAIL_HOST=smtp.hostinger.com`, `MAIL_PORT=465`, `MAIL_USERNAME=donotreply@marketingsunflower.com`, `MAIL_PASSWORD` in each `.env` only). The mailbox predates TapFlower and may be used elsewhere: don't reset its password. After changing mail settings run `php artisan config:cache`. With `MAIL_MAILER=log` alerts go to `storage/logs/laravel.log` instead.

## Weekly report (P2-A)

- `tapflower:weekly-report --scheduled` runs hourly (minute 5) from the same per-minute cron (no new cron entry). For each active restaurant, once it is past Monday 08:00 in the restaurant's time zone (`tapflower.report.send_time`), it builds last week's report (Monday–Sunday, restaurant time; a restaurant with its own weeks, below: 08:00 on the day its week starts), stores it in `reports` and emails it once. Weeks with no visits, answers or messages are stored but not emailed. If the cron was down on Monday, the report goes out on the next run.
- Own weeks per restaurant: `restaurants.report_weeks_from` (a date; empty = Monday to Sunday). From that date weeks run 7 days counted from it, so a Tuesday gives Tuesday to Monday; the days left over just before it join the last Monday week. Inicio and Meseros ("Esta semana", "Semana pasada", the 8-week chart) follow the same weeks. Tuna Azul: 2026-12-29 (owner, 2026-12-29; set by the migration), so its first report covers Dec 21 (go-live) to Dec 28 and the next ones Tuesday to Monday, emailed Tuesdays at 08:00.
- Recipients: the restaurant's `report_email` (comma-separated; editable on `/admin/reportes`), else `alert_email`, else `TAPFLOWER_ALERT_EMAIL`.
- Summary: with `ANTHROPIC_API_KEY` set in `.env` (then `php artisan config:cache`), Claude (`TAPFLOWER_REPORT_MODEL`, default `claude-opus-5-5`, with server-side refusal fallback) writes a short Spanish summary. It sees only the report numbers; manager-message texts only if `TAPFLOWER_REPORT_SUMMARY_MESSAGES=true`, contact fields never. A failed call is logged in `reports.summary_error` and the report goes out without a summary. Without a key there is no summary.
- By hand: `php artisan tapflower:weekly-report tunaazul [--week=YYYY-MM-DD] [--send] [--no-summary]` (any date in the wanted week; default last complete week). Rebuilding replaces the stored report.
- Admin: `/admin/reportes` (weeks, sent status, recipients) and `/admin/reportes/{slug}/{first day of the week}` (preview, generate with summary, send, JSON and per-table CSV: meseros, sucursales, preguntas, dias, clics, mensajes).

## Admin accounts (P2-C)

- The super-admin link stays `/admin?key=<TAPFLOWER_ADMIN_KEY>` (staging: owner's `.deploy/staging-admin.txt`; production: its `.env`). First use creates the `is_admin` user with `TAPFLOWER_ADMIN_EMAIL` (or the alert email).
- Restaurant users: `/admin/usuarios` → add user (restaurant + role owner/manager) → "Crear y enviar invitación por correo" (or copy the link shown once). The invitation is a one-time link, valid 7 days, to choose a password; then they sign in at `/entrar`. "¿Olvidó su contraseña?" emails a one-time link valid 60 minutes. A new link, "Cerrar sus sesiones" or deactivation ends their sessions and trusted devices. `/entrar?r=<slug>` shows the sign-in page in that restaurant's colours (send owners that link).
- Sessions are Laravel's (database driver per `.env`); signing out is the "Salir" button.

## Uploaded brand images (P2-F)

- Admin → Diseño uploads go to `storage/app/public/brand/{slug}/` (kept across releases with the rest of `storage/`) and are served through the `public/storage` symlink. The release script creates the link when it's missing (`artisan storage:link`).
- Backups: include `storage/app/public` with the database; the designer's own images live in git under `public/brand/{slug}/`.

## Sample restaurant on staging

- Food Park (`/foodpark`) is seeded only on staging: `php artisan db:seed --class=FoodParkSeeder --force`. Never run it in production while the static Food Park page is live.
- Cafe Top (`/cafetop`, `CafeTopSeeder`) and Santa Hamburguesa (`/santahamburguesa`, `SantaHamburguesaSeeder`) are staging samples too. The 2026-12-10 migration `restaurant_content` (nullable JSON `content`) is additive: production gets it with its next release, unused until a restaurant has content.
