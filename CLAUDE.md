# TapFlower

NFC + QR tap cards for restaurants, built by Marketing Sunflower (Mexico). A diner taps a waiter's card (or scans its QR) and lands on the restaurant's tap page: menu, review links, survey, branches, social links, optional Wi-Fi, all in the restaurant's branding. Every tap, scan, click and survey answer is recorded per waiter and per branch, and later turned into a weekly report that points owners to recurring pain points.

- Production: tap.marketingsunflower.com (live since 2026-12-05 ~23:00 Mexico time; the old static site is retired)
- Staging: https://tap-staging.marketingsunflower.com/tunaazul (production's robots.txt disallows `/staging/`)
- Repo: lplimbos/TapFlower (GitHub), branch `main`
- Owner / sole admin: lplimbos (lplimbos@gmail.com)

## Where things stand (2026-12-15)

- **In production:** Tuna Azul and Brasero, with everything up to P2-K (secure sign-in and per-restaurant admin look, released 2026-12-13). Production has only the owner's super-admin account so far; restaurant users still need invitations.
- **Staging only:** samples Food Park, Cafe Top, Santa Hamburguesa, and the static Tuk Tuk page. Seed files mark them staging-only, so production refuses them.
- Work-package log, go-live record, next steps and the owner's open items: `docs/status.md`. Read it before planning new work.

## Docs

- `docs/status.md`: what's done and where, release history and backups, open items waiting on the owner.
- `docs/features.md`: how each feature works (design, printed cards, sign-in, admin look and access, routes, importer/exporter, seeders).
- `docs/restaurants.md`: per-restaurant setup notes (Tuna Azul, Brasero, Cafe Top, Santa Hamburguesa, Food Park/Tuk Tuk).
- `docs/servers.md`: staging/production layout on Hostinger, SSH and connector access, the no-SSH job runner, older Windows/Claude Desktop setups.
- `docs/deploy.md`: one-time server setup, release steps, and how cards, survey, tracking, alerts, reports and accounts are configured.

## How to work here (for agents)

- **Where the code lives:** the owner's Unraid server, `/config/workspace/TapFlower` (a clone of GitHub; Claude Code sessions run there). The server has a second clone at `/config/workspace/claude-dev/TapFlower`, from which the 2026-12-13 production release ran. **GitHub `main` is the meeting point:** commit and push from one clone, `git pull` in the other, and don't edit the same branch in both. A cloud session works in its own clone of GitHub and pushes a branch. The owner's Windows PC still has an older copy (`docs/servers.md`).
- **Tests:** `scripts/test-on-server.sh [filter]` (host `tf` from `~/.ssh/config`; `SSH_CONFIG=file` to override) uploads the committed HEAD to `~/tapflower-ci` on the Hostinger server and runs the suite under PHP 8.4 (the app needs PHP 8.4; don't count on it where Claude runs). A red test blocks a release.
- **Release staging:** `STAGING_SSH=tf scripts/release-staging.sh`. **Release production:** `STAGING_SSH=tf STAGING_DIR=domains/marketingsunflower.com/tapflower-prod scripts/release-staging.sh`. Only with the owner's OK, and back up the production DB to `~/backups/` first. Both upload a git archive, keep `.env`, `vendor/` and `storage/`, run composer, migrate and caches.
- **Hosting:** SSH 82.198.236.22, port 65002, user u304710597 (host `tf`). Staging and production folders, databases and what is served where: `docs/servers.md`. The Hostinger connector can manage databases, mailboxes, PHP settings, cron jobs and subdomains; ask the owner before destructive calls.
- **Browser:** the built-in browser has no Hostinger sign-in; hPanel pages need the owner to sign in. When the pane is hidden, screenshots can be stale: read state with `javascript_tool` / `get_page_text`.

## Security rules

- **Secrets:** never print them, never commit them (`.env`, keys, passwords). They live in each server's `.env` (mode 600) and the owner's git-ignored `.deploy/` (`ssh_config`, `known_hosts`, `tapflower_deploy(.pub)`, `staging-admin.txt`, `prod_db_password`, `mail_password.txt`). Don't open or print `.env` or `.deploy/` files. Pass secrets to the server on stdin (`ssh tf 'bash script' < file`) and write them with a script, not inline `sed`.
- **Don't touch anything else on the Hostinger account:** 8 other live domains share it (incl. menu.tunaazul.mx); searching them is also blocked. `~/domains/marketingsunflower.com/public_html` is a git checkout of the live marketing site: **never run `git clean` there and don't modify that repo.**
- **Mailbox:** `donotreply@marketingsunflower.com` existed before TapFlower and may be used elsewhere: **don't reset its password.**
- **Production only with the owner's OK:** deploys, database, mailbox, DNS, cron.
- Every new admin route must sit in one of the `restaurant.access` groups in `routes/web.php` (no access answers 404, so one restaurant can't learn another exists).

## Product rules (don't break these)

- **No review gating.** Review links are visible to every diner, whatever they answered. A 2/5 diner still sees the Google button next to "Avisar al gerente directamente." System rule, not a setting; covered by tests (Google policy, US FTC fake-review rule).
- **Cards are permanent.** 6-character code, `/c/K7Q2MX`, alphabet without lookalikes (no 0/O/1/I/L). Who holds a card is data; reassigning is a DB change. Exception (owner decision 2026-12-03): Tuna Azul's cards print the waiter's name ("Te atendió"), so a printed card stays with that waiter; a new waiter gets a new card from the reserve codes. Card URLs always use the production domain.
- **History is never rewritten.** Events and answers record the waiter and branch holding the card at tap time (`card_assignments` has from/to dates).
- **One readable link per restaurant**, `/{slug}` (e.g. `/tunaazul`). It never changes.
- **NFC vs QR are distinguishable:** chip `…/c/CODE?n`, QR `…/c/CODE?q`, no marker = counted as a chip tap (some chips were locked without the `?n`, owner decision 2026-12-23). Only `/{slug}` counts as a link visit.
- **Chips are locked (read-only) after writing**; the card check page confirms chip, QR and printed code match.
- **Privacy:** no raw IPs (salted hashes only; `TAPFLOWER_IP_SALT`, falls back to `APP_KEY`, refuses to run unsalted). Survey answers are anonymous. Diner pages set no cookie except `tf_lang` (language toggle); no session, no CSRF cookie. The only browser storage is `tf_d` in localStorage: a random anonymous phone id (32 hex) for self-scan checks, stored server-side only as a salted hash (`events.device_hash`); it is in the aviso. The only personal data is what a diner leaves in "Avisar al gerente". Every tap page links to `/privacidad`.
- **Spanish first.** Admin, alerts and reports in Spanish. Diner pages ES/EN (from `?lang`, then the `tf_lang` cookie, then the phone's language), with a toggle.
- **Data hygiene:** bots, link previews and prefetches are not counted. One diner, one visit: the page writes its visit id into the address (`?v=`, `history.replaceState`), so a reload within 3 hours from the same phone continues the visit (no new event, same survey question, rotation not moved); a double chip read (same IP + browser string + card within 10 s) also continues it. The no-id window is short on purpose: every iPhone on the restaurant's Wi-Fi looks like the same phone, and per-waiter counts are what we sell.
- **Diner submissions are limited per visit** (answers 30, messages 5, clicks 100 per 10 min) with a high per-IP ceiling (whole dining rooms and mobile carriers share IPs). A real complaint must never bounce.
- **Speed:** tap page under 1 second on a phone (staging: ~0.4 s server time; brand images self-hosted and compressed).

## Stack

- Laravel 13 + MariaDB on Hostinger Premium shared hosting. PHP 8.4 required (lockfile needs >= 8.4.1); the host's default CLI is older, so always use `/opt/alt/php84/usr/bin/php`.
- No long-running workers. One cron per environment runs `schedule:run` every minute (`scripts/cron.sh`): heartbeat + `tapflower:send-alerts`.
- Email: `donotreply@marketingsunflower.com` over SMTP (smtp.hostinger.com:465, smtps), configured in both `.env` files.
- Tailwind 4 + Vite; PHPUnit tests; `anthropic-ai/sdk` for the weekly-report summary.

## Code map

- `app/Support/Theme.php` (theme keys, contrast, starter design), `app/Support/BrandImage.php` (upload → WebP).
- `app/Support/Modules.php`: what each restaurant has (`restaurants.modules`, granted in `/admin/modulos`); `module:{key}` middleware gates admin routes. Menu/events edited in Admin → Menú/Eventos (`ContentIds`, `Concerns\EditsContent`). Each module gets its own admin screen and nav entry, not a section inside Contenido. Waiters are a module (only Tuna Azul); without it cards belong to a branch. Card options (`/admin/r/{slug}/tarjetas`) are super-admin only.
- `app/Support/CardCode.php` (codes + chip/QR URLs), `app/Support/QrCode.php` (dependency-free QR encoder, SVG, verified by decoding), `app/Support/VisitToken.php` (encrypted per-visit token), `app/Support/TapLocale.php`, `app/Support/BotDetector.php`, `app/Support/RestaurantContent.php` (cleans `restaurants.content`: inline menu + event series; next vs past editions by date in the restaurant's time zone).
- `app/Services/`: `Team` (waiters + card holders, history-safe), `CardBatches` (batches + print files), `TapPage` (builds the diner page), `SurveyPlanner` (off/percent/rotate/full), `EventRecorder`, `Alerts`.
- `app/Services/Reports/`: `WeeklyReport` (the numbers + rule-based pain points), `ReportSummarizer` (Claude summary, anthropic-ai/sdk), `WeeklyReports` (store + email), `ReportLabels`. Model `Report` (`reports` table). Mail `WeeklyReportMail`; views `reports/body.blade.php` (shared by email and admin), `mail/weekly-report*.blade.php`, `admin/reports/`.
- Views: `resources/views/tap/` (page, survey, manager form, icons, `menu-inline` and `events` blocks with their own CSS/JS), `privacy.blade.php`, `mail/visit-alert*.blade.php`, `admin/`. Wording in `lang/{es,en}/tap.php`.
- Tests: `tests/Feature/{Foundation,Cards,CardPrint,TapPage,Survey,TrackingAndAlerts,Reports,AdminTeam,AdminContent,AdminAccess,AdminDesign,RestaurantContent,RestaurantImport,RestaurantExport,BrandAsset}Test.php`; `tests/TestCase.php` overrides `actingAs()` to add the session epoch.
- `legacy/tap-site/`: snapshot of the old static tap pages (styling reference; also holds the old foodpark/tuktuk pages).
- `/robots.txt` is a route (`routes/web.php`), not a file: production disallows only `/staging/` (tap pages still send `noindex` themselves), every other environment answers `Disallow: /`. The release script deletes a stale `public/robots.txt` (tar only adds files).
- Commands: `tap:import {slug} [--update [--overwrite-content]] [--dry-run]` (restaurant from `database/seed-data/{slug}.php`), `tap:export {slug}`, `tap:assets`, `tapflower:cards {slug} {count}`, `tapflower:cards:export {batch}`, `tapflower:send-alerts`, `tapflower:heartbeat`, `tapflower:weekly-report [slug] [--week] [--send] [--no-summary] [--scheduled]`.
- Per-restaurant data: `database/seed-data/{slug}.php` + a seeder + `public/brand/{slug}/`. Routes, importer, seeders and admin pages in detail: `docs/features.md`.

## Lessons learned (don't repeat)

**Laravel and tests**

- Laravel 13's CSRF middleware is `PreventRequestForgery` (`ValidateCsrfToken` is a subclass). Excluding the subclass doesn't remove it.
- Don't name a command method `context()` (clashes with `Illuminate\Console\Command::context()`).
- Laravel test requests send `Accept-Language: en-us` unless told otherwise, and cookies set with `withUnencryptedCookie` stick to later requests in the same test.
- Laravel's auth guard caches the user between requests in one test: `AdminKey` re-reads it (`refresh()`) so deactivation takes effect immediately (and in tests).
- Blade directives right after a letter (`TapFlower@if`) aren't parsed: build the string in `@php` first.
- Laravel's base `TestCase` has a public `view()` method: a private test helper named `view()` is a fatal error (the suite exits 255).
- `Restaurant::branches()` orders by position, so chaining `orderByDesc('is_default')` onto it doesn't pick the main branch; `defaultBranch()` queries without it.
- Admin links that end up in an `href` must be validated `url:http,https` (Blade escaping doesn't stop `javascript:` URLs).
- Links in emails are built with `App\Support\AppUrl::route()` (on APP_URL), never `route()`/`url()` during a request: those follow the Host header, which a visitor can forge.
- Don't put the owner's real email next to client names in test files (a privacy plugin blocks the write); tests use `example.test` addresses.

**Hosting, CDN and brand files**

- **Brand files are linked with a content hash** (on `main`, staging and production 2026-12-11; checked: all versioned URLs on the pages (22 on staging, 8 on production) serve the same bytes as the plain file, statically through `.htaccess`, not PHP): the tap page writes `/brand/x/logo.webp` as `/brand/x/logo.<md5:8>.webp` (`App\Support\BrandAsset`, applied in `TapPage` to branding, menu link, menu and event photos); `public/.htaccess` maps it back to the file, route `brand.versioned` is the fallback. `php artisan tap:assets` (run by the release script) writes `bootstrap/cache/brand-assets.php`. So a replaced image in `public/brand/` shows at once despite the CDN. Photos *inside* a static `menu.html` (relative `fotos/…`) are not versioned: give a replaced one a new file name.
- **Hostinger's CDN (hcdn) caches redirects** (and caches static pages for hours). After go-live it kept serving the old static site's 301 `/tunaazul` → `/tunaazul/` while the app redirected back: a loop / old page. Fixes: `public/.htaccess` no longer redirects `/{slug}/` (Laravel serves it), and purge the subdomain itself: connector `hosting_cache_clear` with `domain: tap.marketingsunflower.com, scope: cdn` (purging `marketingsunflower.com` alone did not clear it). App responses are `no-cache` (DYNAMIC), so the app itself isn't cached.

**App behaviour worth knowing**

- Alerts: a visit is emailed only once its newest open alert is past the 3-minute grace period (rating + message seconds apart = one email). A failed send is retried with growing waits (5 min → 8 h, 8 tries, ~16 h; `SendAlerts::RETRY_MINUTES`); after that the restaurant's Inicio dashboard shows a warning. A later message from an already-emailed visit doesn't repeat its low ratings.
- The weekly-report summary sends Claude numbers only: free-text answers and "Otro: …" texts become counts (`ReportSummarizer::input`). A failed scheduled report email is resent from the stored report (no new Claude call).
- Card batches can only be made from the admin on the server whose host matches `TAPFLOWER_CARD_URL` (`CardBatchController::cardsWorkHere`); on staging use the command with `--allow-test-url` for QA batches.

**Front end**

- CSS: an element's own `display` overrides the `hidden` attribute; the page has `[hidden]{display:none!important}`. The `x-tr` component wraps text in its own `<span>`: style chips with `> span`.
- Headless Chrome's user agent contains "HeadlessChrome", so screenshots of tap pages show no survey (bot filter). Pass a phone `--user-agent` and use `/admin/r/{slug}/diseno/vista` so no visit is recorded.

**Shell and tools**

- `.env.example` has commented `# MAIL_…=` lines: when editing `.env` by key, match `^KEY=` and check for duplicates afterwards.
- `read -r` returns non-zero on input without a trailing newline (breaks `&&` chains under `set -e`).
- Auto-mode blocks destructive database commands (e.g. `migrate:fresh`) and searching other domains; prefer non-destructive alternatives.
- In the Bash tool, heredocs collapse `\\` to `\`: in Python fix scripts use `chr(92)` for backslashes.

**Windows PC only** (older setup, see `docs/servers.md`)

- Git Bash rewrites arguments that start with `/` (e.g. `/admin/...` in curl `-w`) into Windows paths: set `MSYS_NO_PATHCONV=1`. `.deploy/staging-admin.txt` holds a label line plus the full admin URL; extract the URL, never print it. With `MSYS_NO_PATHCONV=1`, file arguments such as curl's cookie jar must be Windows paths (`C:/…`), not `/tmp/…` (otherwise the login silently doesn't stick and admin pages return 404).
- Headless Chrome on this PC: Windows scaling + a ~500 px minimum window make screenshots crop the right side. For phone-width checks load the page in a 390 px `<iframe>` and pass `--force-device-scale-factor=1`.

## Business context

- MXN pricing: setup fee + monthly; replacement cards charged. Amounts not set. Invoices need IVA 16% + CFDI.
- Tuna Azul paid setup, pays nothing through 2027, monthly from 2028. Promised: per-waiter reporting, customizable surveys, menu, review links.
- Growth goal: 9 restaurants within ~90 days of launch; about 3 more Marketing Sunflower clients being onboarded.
- Card stock: 100 NTAG215 (MercadoLibre, ~1 week lead time); will need 150–200.
- First client: Tuna Azul (live since 2026-12-05).
- Sales pitch: lead with the per-waiter data and the report, not the card (cards are easy to copy).

## Working rules

- **`main` is the source of truth.** Small commits that say what changed and why; push after each piece of work. Branches only for risky experiments.
- **Tests before staging; staging after every step; production only with the owner's OK** (deploys, database, mailbox, DNS, cron).
- **Keep the docs true:** `docs/status.md` after each release (work packages, owner's open items), `docs/restaurants.md` when a restaurant changes, `docs/features.md` when a feature changes, `docs/deploy.md` and `docs/servers.md` for how servers are set up. This file only for rules, how to work and lessons learned; keep it short, since every session loads it.
