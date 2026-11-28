# TapFlower

NFC + QR tap cards for restaurants, built by Marketing Sunflower (Mexico). A diner taps a waiter's card (or scans its QR) and lands on the restaurant's tap page: review links, menu, survey, social links, optional Wi-Fi, all in the restaurant's branding. Every tap, scan, click and survey answer is recorded per waiter and per branch, and later turned into a weekly report that points owners to recurring pain points.

- Live domain: tap.marketingsunflower.com (currently the old static site; the new app replaces it at go-live)
- Staging: https://tap-staging.marketingsunflower.com/tunaazul (also tap.marketingsunflower.com/staging)
- Repo: lplimbos/TapFlower (GitHub)
- Owner / sole admin: lplimbos (lplimbos@gmail.com)
- First client: Tuna Azul. **Goal: get Tuna Azul live on the new system as soon as possible.**

Work now continues in Claude Desktop. Earlier planning and build steps were done in Paperclip; everything needed from that is captured in this file. Don't rely on Paperclip task IDs or secrets stored there.

## Product rules (don't break these)

- **No review gating.** Review links are visible to every diner, whatever they answered in the survey. A 2/5 diner still sees the Google button next to "Tell the manager directly." This is a system rule, not a setting, and needs an automated test (Google policy and the US FTC fake-review rule).
- **Cards are permanent.** Waiter cards carry a 6-character short code: `/c/K7Q2MX`. The alphabet has no lookalikes (no 0/O/1/I/L). Who holds a card is data, never printed. Reassigning a card is a DB change, not a reprint.
- **History is never rewritten.** Each event records the waiter (and branch) holding the card at the time of the tap (`card_assignments` has from/to dates).
- **One readable link per restaurant**, `/{slug}` (e.g. `/tunaazul`), for table tents, Instagram and so on. It never changes.
- **NFC vs QR are distinguishable.** Same code, small marker in the URL, so reports show which one diners use.
- **Chips are locked (read-only) after writing.** A card check page confirms chip and QR match before a card is handed over.
- **Privacy:** no raw IPs. Store a salted hash only (`TAPFLOWER_IP_SALT`, falls back to `APP_KEY`, refuses to run with no salt). Survey answers are anonymous. The only personal data is what a diner chooses to leave in "Tell the manager directly." Every tap page links to the aviso de privacidad.
- **Spanish first.** Admin and reports are in Spanish. Diner pages are ES/EN, auto-detected from the phone language, with a toggle.
- **Data hygiene:** filter bots and link-preview crawlers; collapse duplicate taps (same phone, ~1 minute).
- **Speed:** tap page loads in under 1 second on a phone.

## Stack and hosting

- Laravel + MySQL/MariaDB on Hostinger Premium shared hosting (no VPS at this scale).
- PHP 8.4 is required (the lockfile needs >= 8.4.1). The host's default CLI is 8.2. Always use `/opt/alt/php84/usr/bin/php` on the server.
- No long-running workers. One cron runs the Laravel scheduler every minute. Queued work runs via `queue:work --stop-when-empty` from the scheduler.
- Email via a Hostinger mailbox over SMTP.
- See `docs/deploy.md` for full setup and release steps.

## Server facts (Hostinger)

- SSH: 82.198.236.22, port 65002, user u304710597. Key: `.deploy/tapflower_deploy` in the owner's TapFlower folder (git-ignored), public half added in hPanel. `.deploy/ssh_config` defines host `tf`. Claude reaches it from the Desktop shell (needs the account's full network access setting on). The old Paperclip key (`tapflower-deploy@limbosoft`) is unused and can be removed from hPanel.
- Run the tests on the server: `scripts/test-on-server.sh` (throwaway `~/tapflower-ci`). Release staging: `STAGING_SSH=tf scripts/release-staging.sh` (with `.deploy/ssh_config` copied to `~/.ssh/config` in the shell).
- Staging admin link (with key) is in `.deploy/staging-admin.txt`.
- Staging app: `~/domains/marketingsunflower.com/tapflower-staging/` (outside public_html). `public_html/tap/staging` is a symlink to its `public/`.
- Staging DB: `u304710597_tapstaging` (database and user). The password is in the server's `.env` only, never in the repo.
- Staging has no `.git`. Release with `SSH_KEY=/path/to/key scripts/release-staging.sh` (uploads a git archive, re-adds the PHP 8.4 AddHandler line to `public/.htaccess`, runs composer, migrate and caches).
- Cron (hPanel → Advanced → Cron Jobs, every minute): `/bin/bash /home/u304710597/domains/marketingsunflower.com/tapflower-staging/scripts/cron.sh`. hPanel rejects `>` and `&`, hence the script. `crontab` isn't available over SSH.
- `~/domains/marketingsunflower.com/public_html` is a git checkout of the live marketing site, with `tap/` untracked. **Never run `git clean` there, and don't modify that repo.** The current live tap pages are plain HTML in `public_html/tap/` (tunaazul/, foodpark/, tuktuk/).
- 8 other live domains share this account (including menu.tunaazul.mx). Don't touch them.
- Non-production environments send `noindex,nofollow`.

### Hostinger connector (available in Claude Desktop)

Claude has direct access to the Hostinger account through the Hostinger connector. Use it before asking the owner to do things in hPanel. It can:
- Read files and list directories under a website's document root (it refuses symlinks and files that look like secrets, so `.env` can't be read this way).
- Manage databases (list, phpMyAdmin sign-on link, remote access rules) and PHP version/extensions/php.ini options per website.
- Set up email: mailboxes, aliases, forwarders. This can create or reset the `donotreply@marketingsunflower.com` mailbox, so that open item no longer has to wait on the owner. The password still goes only into the server `.env`.
- Git deploys into a website directory (clone or pull + `composer install`), using the account's Git SSH key as a GitHub deploy key.

It can't run shell commands, so `artisan migrate`, `artisan test`, caches and `scripts/release-staging.sh` still need SSH. The staging app also sits outside `public_html`, which the file tools can't reach. Read-only calls are fine; ask the owner before any destructive call (overwriting a deploy, PHP version switch, deletions).

## Repo layout (so far)

- `database/migrations/…_create_tapflower_schema.php`: restaurants, waiters, cards, card_assignments, survey_templates, survey_questions, events, survey_answers, alerts.
- `database/seeders/`: `TunaAzulSeeder` reading `database/seed-data/tunaazul.php`, plus `SurveyTemplateSeeder` (default template copied per restaurant).
- `app/Console/Commands/SchedulerHeartbeat.php`: writes `storage/logs/scheduler-heartbeat.log` every minute (proves the cron works).
- `routes/web.php`: `/`, `/{slug}` placeholder, `/c/{code}` (resolves the card; placeholder page until WP3), `/admin/*`.
- `app/Support/CardCode.php` (codes + chip/QR URLs), `app/Support/QrCode.php` (dependency-free QR encoder, SVG), `app/Services/CardBatches.php` (batches + print files).
- `tapflower:cards {slug} {count}` and `tapflower:cards:export {batch}` artisan commands.
- `/admin?key=TAPFLOWER_ADMIN_KEY` (shared key until Phase 2 logins): `/admin/tarjetas` creates batches and downloads the print-shop zip; `/admin/revisar` is the card check page (Web NFC read/write/lock + camera QR on Android Chrome, manual paste elsewhere).
- `scripts/cron.sh`, `scripts/release-staging.sh`
- `legacy/tap-site/`: snapshot of the current live tap pages, for styling reference only. Its README lists colors and fonts per venue.

## Progress

| WP | What | State |
|----|------|-------|
| WP1 | Laravel scaffold, schema, Tuna Azul seed, staging deploy, cron | Done, QA approved. On `main`. |
| — | Copy legacy tap site into repo | Done. On `main` (`legacy/tap-site/`). |
| WP2 | Card codes, print file, card check page | Done, on `main`, tests pass (PHP 8.4), **released to staging**. |
| WP3 | Tap page (blocks, ES/EN, aviso de privacidad) | Done, on `main`, tests pass (PHP 8.4), **released to staging**. Aviso needs owner/lawyer review. |
| WP4 | Survey modes + no-gating test | Done, on `main`, tests pass (PHP 8.4), **released to staging**. |
| WP5 | Tracking, bot filtering, low-score alerts | Done, on `main`, tests pass (PHP 8.4), **released to staging**. |
| WP6 | End-to-end QA on real phones + owner sign-off on staging | Not started |
| WP7 | Production go-live for Tuna Azul | Not started |

## Path to launch (in order)

The fastest route to go-live is set by the physical cards: the print shop needs ~3 days, then chips must be written, locked and checked. So the card codes and print file come first, and the tap page, survey and tracking are built while the cards are being printed.

### Databases

- Staging: `u304710597_tapstaging` (exists; checked via the Hostinger connector).
- Production: `u304710597_tapprod` (created via the connector). Password only in the production `.env` and the owner's git-ignored `.deploy/prod_db_password`.

### Production app

- Folder: `~/domains/marketingsunflower.com/tapflower-prod/` (outside public_html; **not served yet**: tap.marketingsunflower.com still shows the old static site until go-live).
- `.env`: production, debug off, own APP_KEY / IP salt / admin key, `MAIL_MAILER=log` until the mailbox password is in.
- Migrated and seeded (Tuna Azul, 2 branches, 8 questions). Release with `STAGING_SSH=tf STAGING_DIR=domains/marketingsunflower.com/tapflower-prod scripts/release-staging.sh`.
- **No cron yet for production.** Add at go-live in hPanel → Cron Jobs (every minute): `/bin/bash /home/u304710597/domains/marketingsunflower.com/tapflower-prod/scripts/cron.sh`.
- Card batch **`tunaazul-1`: 20 cards, created in production.** Zip in the owner's `TapFlower\Imprenta\tunaazul-1.zip` (git-ignored). All 20 QR codes decoded and checked against their URLs.
- Before go-live, the card check page (`/admin/revisar`) only works where the cards exist. Production isn't served yet, so either check chips after the domain switch, or copy the batch's card rows into staging first.
- Go-live must keep the other venues' static pages (`public_html/tap/foodpark/`, `tuktuk/`) working when tap.marketingsunflower.com points at the new app.

### Step 0 — Close out WP1

- [x] Repo cloned into this folder.
- [x] `php artisan test` runs on the server under PHP 8.4 (`scripts/test-on-server.sh`); all pass.
- [x] Confirmed: the heartbeat log shows one line per minute (a duplicate cron entry was removed by the owner; it used to log twice).
- [x] Everything (WP1–WP5, legacy snapshot) merged into `main`.

### Step 1 — WP2: Card codes and print file (critical path)

- [x] Artisan command + admin page: create a batch, output a zip with QR SVGs + printed code (`imprenta.csv`), chip-writing list (`chips.csv`), proof sheet and print-shop instructions.
- [x] Card check page.
- [x] All tests pass on the server under PHP 8.4 (50). Running them caught 3 real bugs (Laravel 13 CSRF middleware rename, a method-name clash in the alert sender, duplicate alert emails), all fixed.
- [x] Released to staging, `TAPFLOWER_ADMIN_KEY` set, migrations run, Tuna Azul reseeded (placeholder waiters/cards from WP1 deactivated, not deleted). Full diner flow tested on staging: tap page, survey, follow-up, manager message, events, alert emails (log driver).
- [x] Production app + database set up; batch `tunaazul-1` (20 cards) created there; zip in `TapFlower\Imprenta\`.
- [ ] Owner reviews the proof sheet and sends the zip to the print shop (~3 days turnaround).
- Chip URL: `https://tap.marketingsunflower.com/c/CODE?n`; QR: `…/c/CODE?q`. Cards always use the production domain, even when created on staging (they're permanent). Taps only open the new app after go-live; the check page works before that.
- QR encoder verified here by decoding 270 generated codes and a rendered proof sheet with OpenCV.
- Tuna Azul has no waiter names yet: cards start unassigned and open the Versalles tap page. Assigning them later is a data change.

### Step 2 — WP3: Tap page

- [x] Routes `/c/{code}` and `/{slug}`. Disabled or unknown cards get a friendly fallback page.
- [x] Blocks: menu, reviews, branches, Wi-Fi (+ survey slot for WP4). **Design follows the new Tuna Azul web menu** (Claude artifact "Tuna Azul Menú"): mural hero, wave edges, Bricolage Grotesque/Figtree/Yellowtail, same palette incl. dark mode. Images self-hosted in `public/brand/tunaazul/`.
- [x] **Branches** migration (`branches` table, `branch_id` on waiters, cards, card_assignments, events, survey_answers). Second branch is named **Olas Altas** (as in the web menu), slug `olas-altas`. A restaurant has many branches. Review links (and "Cómo llegar") belong to a branch, waiters belong to a branch, and events and survey answers record the branch. `/tunaazul` defaults to Versalles. Adding a branch's links later must need no code change.
- Tuna Azul content is in `legacy/tap-site/tunaazul/index.html`: logo, colors, fonts, menu (menu.tunaazul.mx), Google + TripAdvisor links (both are Versalles), Facebook, Instagram, TikTok, phone, two branches (Versalles, Zona Romántica) with "Cómo llegar" links.
- Wi-Fi: off for Tuna Azul (the block exists but is disabled).
- Use the Versalles review links everywhere until Zona Romántica's links arrive.
- [x] Aviso de privacidad draft at `/privacidad`, ES + EN (written to the LFPDPPP of March 2025; regulator is now the Secretaría Anticorrupción y Buen Gobierno). **Owner/lawyer review pending**, incl. retention periods (12 months for messages/contacts, 24 for visit records).
- [x] Staging reseeded with WP3 data (placeholder rows deactivated instead of a fresh migrate).
- Responsible party: Sunflower Marketing, Valle Del Nispero 265, Bahía de Banderas, Nayarit 63735, privacy contact lplimbos@gmail.com. Only Sunflower's name appears on it. The owner or a lawyer reviews the draft before launch.

### Step 3 — WP4: Survey (can run in parallel with WP5)

Done: modes in `restaurants.survey_settings` (off/percent/rotate/full), question groups (main/followup/comment), answers tied to the waiter holding the card at tap time via an encrypted visit token, "Avisar al gerente directamente" stored in `manager_messages`, no-gating tests. Diner routes no longer set session/CSRF cookies. Details in `docs/deploy.md`.


- [ ] Display modes per restaurant: off, percentage of diners, rotating single question (round robin), full survey.
- [ ] Answer types: 1–5 rating, yes/no, pick one (with "Otro" free text).
- [ ] Optional comment, plus "Tell the manager directly" with optional contact details.
- [ ] Automated test: review links render regardless of answers.
- Tuna Azul setup (approved by owner): each diner gets one rotating rating or yes/no question, then the two "pick one" questions as an optional short step.
  - Rating 1–5: ¿Tiempo de espera de los platillos? · ¿Lo recibieron en la entrada con buena actitud? · Limpieza del restaurante (áreas comunes, baños) · ¿Sabor de sus alimentos? · ¿Sabor de las bebidas?
  - Yes/No: ¿El mesero se presentó con su nombre? (per waiter; restaurant-wide until cards are assigned)
  - Pick one: ¿Cómo nos conoció? Instagram · Google · TripAdvisor · YouTube · TikTok · Boca en boca · Pasando por la calle · Radio · Otro (free text)
  - Pick one: ¿Desde cuándo nos conocen? Es mi primera visita · Menos de 6 meses · 6 meses a 1 año · 1 a 3 años · Más de 3 años

### Step 4 — WP5: Tracking and alerts

Done: tap/scan/visit + click events (beacon), bot/prefetch filter, 60 s duplicate collapse, `tapflower:send-alerts` every minute (3 min grace, one email per visit, Reply-To the diner if they left an email). Details in `docs/deploy.md`. Until the mailbox exists, alerts go to the log (`MAIL_MAILER=log`).


- [ ] Events: tap, scan, review-link click, menu/social/Wi-Fi opens, survey answers. Bot filtering, duplicate collapse, salted IP hash.
- [ ] Same-day alert email on any 1 or 2 rating, or any "tell the manager" complaint. A "No" on the waiter introduction goes in the report, not an alert.
- From `donotreply@marketingsunflower.com` to lplimbos@gmail.com. The mailbox password isn't set yet (owner to provide, as a server `.env` value, never committed). Until then, use the `log` mail driver on staging.

### Step 5 — WP6: QA and sign-off

- [ ] Full diner flow on real iPhone and Android (tap, scan, each survey mode, both languages); re-check the no-gating rule.
- [ ] Owner reviews and signs off on staging.
- [ ] Owner writes and locks the chips and checks every card on the card check page.

### Step 6 — WP7: Go-live

- [ ] Back up `public_html/tap/` first.
- [ ] Serve the new app for tap.marketingsunflower.com; live `/tunaazul` must keep working.
- [ ] Hand the cards to Tuna Azul. Done when live taps are recorded in production.

## Phase 2 (after launch, not now)

Admin screens (Spanish, single user): restaurants, branches, waiters, card batches and assignment, tap page blocks, survey editor. Weekly report: numbers + a Claude-written summary, email, admin page, CSV/JSON export. Google Business Profile review counts and text. Billing records later. **Phase 1 must record everything so reports start from launch day.**

Later ideas: owner dashboard, reports sent directly to owners, Wi-Fi-for-contact capture (explicit consent, off by default), stickers and table tents, loyalty or offer block, "table needs help" button.

## Business context

- MXN pricing: setup fee + monthly; replacement cards charged. Amounts not set yet. Invoices need IVA 16% + CFDI.
- Tuna Azul paid setup, pays nothing through 2027, monthly from 2028. Promised: per-waiter reporting, customizable surveys, menu, review links.
- Growth goal: 9 restaurants within ~90 days of launch. About 3 more Marketing Sunflower clients are being onboarded.
- Card stock: 100 NTAG215 (MercadoLibre, ~1 week lead time). Will need 150–200.
- Sales pitch: lead with the per-waiter data and the report, not the card (cards are easy to copy).

## Open items on the owner's side

- [ ] The `donotreply@marketingsunflower.com` mailbox exists (since Oct 2026, may be used elsewhere, so its password is NOT reset). Owner puts the password in `TapFlower\.deploy\mail_password.txt` (git-ignored, one line); Claude then copies it into the staging and production `.env` without printing it and switches `MAIL_MAILER=smtp`.
- [x] SSH key set up (`.deploy/`), added in hPanel.
- [ ] Submit the Google Business Profile API access request (approval can take weeks; Phase 2 needs it).
- [ ] Olas Altas (Zona Romántica) Google and TripAdvisor review links (don't block launch).
- [ ] Confirm the right social accounts and TripAdvisor page: the old tap page uses instagram.com/tunaazul, a facebook.com/share link and TikTok @tuna.azul.oficial; the web menu uses instagram.com/tunaazulpv, facebook.com/tunaazulpv and a different TripAdvisor page (d10132485). The tap page currently uses the old tap page's links.
- [ ] Waiter names and their branches (don't block launch).
- [ ] Setup fee and monthly price amounts.

## How we work

These replace the rules generated by Paperclip.

- **`main` is the source of truth.** Commit straight to `main` in small commits that each say what changed and why, and push after each piece of work. Use a branch only for a risky experiment.
- **Claude can push** to `lplimbos/TapFlower` (GitHub write access granted in Claude Desktop). The owner's local copy is `C:\Users\limbos\Desktop\TapFlower`. That computer's shell can't reach GitHub, so Claude syncs it from its own clone.
- **Tests before staging:** `php artisan test` under PHP 8.4 (`/opt/alt/php84/usr/bin/php` on the server). A red test blocks the release.
- **Staging after every step; production only with the owner's OK.** Production changes (deploys, database, mailbox, DNS) are confirmed with the owner first.
- **Never commit secrets** (`.env`, SSH keys, DB or mail passwords). They live only in each server's `.env`.
- **Don't touch anything else on the Hostinger account:** the other 8 domains, and the `public_html` git checkout of the marketing site.
- **Keep the docs true:** `docs/deploy.md` for how servers are set up, this file for status and decisions. Tick checkboxes and update the Progress table as work lands.
- **Restaurant content is data** (`database/seed-data/<slug>.php` until the Phase 2 admin), not code.
