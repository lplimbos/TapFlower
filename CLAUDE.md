# TapFlower

NFC + QR tap cards for restaurants, built by Marketing Sunflower (Mexico). A diner taps a waiter's card (or scans its QR) and lands on the restaurant's tap page: menu, review links, survey, branches, social links, optional Wi-Fi, all in the restaurant's branding. Every tap, scan, click and survey answer is recorded per waiter and per branch, and later turned into a weekly report that points owners to recurring pain points.

- Live domain: tap.marketingsunflower.com (**the app is live since 2026-12-05 ~23:00 Mexico time**: Tuna Azul + Brasero; the old static site is retired)
- Staging: https://tap-staging.marketingsunflower.com/tunaazul (also tap.marketingsunflower.com/staging/, disallowed in production's robots.txt)
- Repo: lplimbos/TapFlower (GitHub), branch `main`
- Owner / sole admin: lplimbos (lplimbos@gmail.com). Owner's local copy: `C:\Users\limbos\Desktop\TapFlower`
- First client: Tuna Azul. **Goal: Tuna Azul live on the new system as soon as possible.**

## Where things stand

Phase 1 is built, tested (PHP 8.4, on the server; 108 tests incl. Phase 2) and running on staging. **Production went live 2026-12-05 (owner's request, WP6 phone QA skipped by the owner)** with Tuna Azul and Brasero at commit `709b289`; backups from just before: `~/backups/tapprod-20261206-045201.sql.gz` and `~/backups/tap-static-20261206-045201.tgz`. The first card batch is ready for the print shop.

**Plan change (2026-11-28, owner):** cards are printed the week of 2026-11-30, so everything that needs real cards (QA on phones, go-live, chip writing) moves to the end. Until then we do Phase 2 dev work: reports, admin panels, more features.

| WP | What | State |
|----|------|-------|
| WP1 | Laravel scaffold, schema, seed, staging, cron | Done |
| WP2 | Card codes, print files, card check page | Done, on staging. Batch `tunaazul-1` (20 cards) created **in production** |
| WP3 | Tap page (web-menu design, branches, ES/EN, aviso de privacidad) | Done, on staging. Aviso awaits owner/lawyer review |
| WP4 | Survey modes, "Avisar al gerente", no-gating tests | Done, on staging |
| WP5 | Tracking, bot filter, duplicate collapse, alert emails | Done, on staging. Real email (SMTP) working on staging and production |
| P2-A | Weekly report: numbers, Claude-written summary, admin page, CSV/JSON, email, weekly schedule | Done, on staging (test email sent 2026-11-28). Claude summary waits for an Anthropic API key |
| P2-B | Admin screens: waiters + card assignment, card disable/enable, manager-message inbox | Done, on staging |
| P2-B2 | Admin screens: branches (incl. review links), page (menu, social, Wi-Fi, blocks, headings, alert emails), survey editor | Done, on staging |
| P2-C | Accounts and per-restaurant access: super-admin (key link) + restaurant users (owner/manager) with personal sign-in links | Done, on staging. A login page (email + link) can come later |
| P2-D2 | Admin look: sunflower theme, sidebar, generative falling-petal background, "Inicio" dashboard (`/admin/r/{slug}`) | Done, on staging |
| P2-F | Design system: theme record per restaurant (`branding` + `branding_original`), owner self-service **Diseño** page with guardrails and live preview, super-admin **Restaurantes** list + "Nuevo restaurante", Food Park as a staging sample | Done, on staging |
| P2-G | Review fixes (2026-11-28): visit counting (reload/double tap vs. two diners), per-visit rate limits, no diner text to Anthropic, alert retries over ~16 h + dashboard warning, report email resend without a new Claude call, Lotes refuses batches on a server that isn't the card domain, `foodpark` and public folders reserved, sign-in links expire after 90 days and a new link ends old sessions, upload size guard | Done, on staging |
| P2-H | Admin (2026-12-09): **Imprimir tarjetas** (print-ready card PDF per waiter, per-restaurant card art), new waiter + spare card in one form, regrouped menu, Marketing Sunflower pages keep the current restaurant | Done, on staging and **in production** (released 2026-12-09 with the owner's OK; DB backup `~/backups/tapprod-20261209-231603.sql.gz`) |
| P2-I | Meseros page: per-waiter stats at the top (7/30/90 days: visits, review clicks, rating, introduced-by-name, messages), same counting as the weekly report (`WeeklyReport::waiterRows`) | Done, on staging and **in production** (released 2026-12-09; DB backup `~/backups/tapprod-20261209-232602.sql.gz`) |
| P2-J | Page content as data (`restaurants.content`): **menu on the tap page** (tabs per section, photos, prices) and an **event series block** (`events`: next edition + library of past ones with detail sheets; editions move to the library by date). First used by the Santa Hamburguesa sample ("Santo Palomazo") | Done, on staging (2026-12-10). No admin editor yet: content comes from the seed file |
| P2-K | Secure sign-in + per-restaurant admin look (2026-12-12): `/entrar` email + password, 6-digit email code on untrusted devices (30-day trusted-device cookie), one-time invitation/reset links, rate limits, session epoch revocation, 12 h max session, security headers; admin and sign-in pages take the restaurant's palette, fonts and logo; phone layout (tables stack into labelled cards) | Done, tests green on the server. On staging (2026-12-12). **Not in production yet** |
| P2-E | Next feature ideas (owner to pick): owner self-service users, report PDF, card replacement flow, data retention job | Open |
| P2-D | Google Business Profile reviews | Blocked on API access |
| WP6 | QA on real phones + owner sign-off | Skipped before go-live by the owner; still worth doing on production with the printed cards |
| WP7 | Production go-live (Tuna Azul + Brasero) | **Done 2026-12-05** |

## Next steps (in order)

1. **Print the cards (owner, week of 2026-11-30).** One personalized card per waiter: send `TapFlower\Imprenta\tunaazul-1-10tarjetas.zip` (contains `Tarjetas meseros (10).pdf`: the designer's 46 x 76 mm card, 3 mm bleed, front + back per card, with name, QR and code placed; all 10 QRs decoded OK). Made with `scripts/personalize-cards.py` from `Imprenta\Tuna Azul - Tarjeta tap 4x7.pdf`. The other 10 codes of `tunaazul-1` (HG2G4P … ZYKSR2) stay unprinted and unassigned as reserve.
2. **Phase 2 dev while printing (P2-B/P2-C done; next pieces from P2-E with the owner).** Each piece: tests on the server, release to staging, commit + push. Production releases only with the owner's OK (production has everything up to P2-G as of 2026-11-30; back up its DB to `~/backups/` before each release). Staging's cron will email last week's report every Monday 08:00 to the staging alert address.
3. **WP6, QA on real phones on staging (once cards are printed).** iPhone + Android, both languages, survey (rotate, and briefly full/percent/off), follow-up step, "Avisar al gerente", no-gating (review links present after a 1/5), alert email arrives once per visit, plus the new Phase 2 screens. Physical cards point at the production domain, so for staging QA make a test batch whose URLs point at staging: temporarily set `TAPFLOWER_CARD_URL=https://tap-staging.marketingsunflower.com` in staging's `.env`, run `php artisan tapflower:cards tunaazul 3 --batch=qa-1 --allow-test-url`, then restore the setting and `config:cache`. Write those 3 onto spare NTAG215 tags or use the QR SVGs. Owner signs off.
4. **WP7, go-live: DONE 2026-12-05.** What was done (UTC 2026-12-06 04:52–05:01): backups above; tests 110 green on the server; staging + production released at `709b289`; `public_html/tap` (the `tap` subdomain's root) moved to `~/domains/marketingsunflower.com/tap-static-old/` (old static site, not served) and replaced by a symlink to `tapflower-prod/public`; `tapflower-prod/public/staging` symlinks to staging's `public/` so tap-staging (root `public_html/tap/staging`) keeps working; production cron added (heartbeat ticks); 3 test events from the check deleted (production had no real events yet). Smoke test over HTTP OK (`/tunaazul`, `/brasero`, `/c/38QM5A?n`, `/privacidad`, robots). **Not done yet:** survey answer + manager message → alert email on production, and `/admin?key=…` on production (owner). Notes kept from the plan:
   - **Scope (owner, 2026-12-05):** Tuna Azul **and Brasero** go live. **Food Park and Tuk Tuk do not**: their static pages are not copied to production (they stop being served at the switch) and stay on staging only (Food Park sample at `/foodpark`; copy the static `tuktuk/` into `tapflower-staging/public/`). Staging must stay out of search engines (robots route below).
   - Static site backed up 2026-12-05 (File Browser download, not on the server): `/config/workspace/tmp/tap-static-backup-2026-12-05/` on the owner's Unraid workspace (`tunaazul.zip`, `foodpark.zip`, `tuktuk.zip`, `index.html`, `default.php`). Still also `tar` `public_html/tap/` into `~/backups/` over SSH. Never touch the `public_html` git repo itself.
   - How it's served (checked 2026-12-05 with the connector): subdomain `tap` → root `public_html/tap`; subdomain `tap-staging` → root `public_html/tap/staging` (the symlink to staging's `public/`). Switch: in hPanel edit the `tap` subdomain's root to `tapflower-prod/public` (the connector can only delete + re-add a subdomain). Keep `public_html/tap/` and its `staging` symlink in place, or tap-staging breaks. `tap.marketingsunflower.com/staging` stops working after the switch (use tap-staging.).
   - Release `main` to production (backup the prod DB first), then `php artisan db:seed --class=BraseroSeeder --force` on production. The old `/tunaazul/` becomes the app's `/tunaazul` (trailing slash redirects); `/` shows the app's placeholder instead of the old `index.html`.
   - Add the production cron (the Hostinger connector's `hosting_cron-jobs_create` can do it too) in hPanel → Cron Jobs, every minute: `/bin/bash /home/u304710597/domains/marketingsunflower.com/tapflower-prod/scripts/cron.sh`. Check `storage/logs/scheduler-heartbeat.log` ticks once a minute.
   - Smoke test: `/tunaazul`, `/brasero`, `/robots.txt` (production allows, staging `Disallow: /`), `/c/<code>?n`, `/privacidad`, `/admin?key=…` (production admin key is in production's `.env`), one survey answer + one manager message → one alert email.
5. **Write, lock and check the chips** (owner, after go-live so the check page sees production cards): `/admin/revisar` on production with Chrome on Android writes the chip, locks it and confirms chip + QR + printed code match. Alternative before go-live: copy the 20 `tunaazul-1` card rows (and their `card_assignments`) into staging and check there.
6. **Hand the cards to Tuna Azul.** Done when live taps show up in production `events`.

### Waiting on the owner

- [ ] Send `tunaazul-1-10tarjetas.zip` (10 personalized cards) to the print shop. Check the spelling of "America" (printed as sent, no accent) before printing.
- [ ] Review the aviso de privacidad (`/privacidad`), incl. retention: 12 months for manager messages/contacts, 24 for visit records.
- [ ] Which social accounts and Tripadvisor page are right. The tap page uses the old tap site's links (instagram.com/tunaazul, a facebook.com/share link, TikTok @tuna.azul.oficial, Tripadvisor d26724927 = Versalles). The web menu uses instagram.com/tunaazulpv, facebook.com/tunaazulpv and Tripadvisor d10132485 (maybe the Olas Altas listing).
- [x] Olas Altas Google + Tripadvisor review links: entered in production's admin (seen in the 2026-12-11 export: Google place ID link + Tripadvisor d10132485).
- [ ] Versalles shows phone +52 322 178 0657 in production, the same number as Olas Altas (entered in the admin; seen in the 2026-12-11 export). Confirm it's right for both branches.
- [x] Waiter names and branches: added 2026-12-03 on staging and production (Olas Altas: Armando, Enrique, Alfredo, Edwin, Jesús, Anuar, Luis; Versalles: Diego, America, Andrea). Cards assigned in production the same day to match the printed names: 38QM5A Armando, 3BVZKE Enrique, 3EHYK5 Alfredo, 6RFJQ5 Edwin, 7AHCBF Jesús, 8P8CDD Anuar, 9WEDYF Luis, ASWYUT Diego, FU9NUQ America, GS9SRS Andrea.
- [ ] Google Business Profile API access request (Phase 2; approval takes weeks).
- [ ] Setup fee and monthly price amounts.
- [ ] Anthropic API key for the weekly-report summary (`ANTHROPIC_API_KEY` in staging's and production's `.env`, passed on stdin, then `config:cache`). Until then reports are numbers only.
- [ ] Aviso de privacidad: the weekly summary sends aggregated, anonymous report numbers to Anthropic (Claude). Manager-message texts are not sent unless `TAPFLOWER_REPORT_SUMMARY_MESSAGES=true`; turning that on means the aviso must name Anthropic as a processor.
- [ ] Optional: remove the old Paperclip SSH key (`tapflower-deploy@limbosoft`) in hPanel.

## Product rules (don't break these)

- **No review gating.** Review links are visible to every diner, whatever they answered. A 2/5 diner still sees the Google button next to "Avisar al gerente directamente." System rule, not a setting; covered by tests (Google policy, US FTC fake-review rule).
- **Cards are permanent.** 6-character code, `/c/K7Q2MX`, alphabet without lookalikes (no 0/O/1/I/L). Who holds a card is data; reassigning is a DB change. Exception (owner decision 2026-12-03): Tuna Azul's cards print the waiter's name ("Te atendió"), so a printed card stays with that waiter; a new waiter gets a new card from the reserve codes. Card URLs always use the production domain.
- **History is never rewritten.** Events and answers record the waiter and branch holding the card at tap time (`card_assignments` has from/to dates).
- **One readable link per restaurant**, `/{slug}` (e.g. `/tunaazul`). It never changes.
- **NFC vs QR are distinguishable:** chip `…/c/CODE?n`, QR `…/c/CODE?q`, no marker = typed/shared link.
- **Chips are locked (read-only) after writing**; the card check page confirms chip, QR and printed code match.
- **Privacy:** no raw IPs (salted hashes only; `TAPFLOWER_IP_SALT`, falls back to `APP_KEY`, refuses to run unsalted). Survey answers are anonymous. Diner pages set no cookie except `tf_lang` (language toggle); no session, no CSRF cookie. The only personal data is what a diner leaves in "Avisar al gerente". Every tap page links to `/privacidad`.
- **Spanish first.** Admin, alerts and reports in Spanish. Diner pages ES/EN (from `?lang`, then the `tf_lang` cookie, then the phone's language), with a toggle.
- **Data hygiene:** bots, link previews and prefetches are not counted. One diner, one visit: the page writes its visit id into the address (`?v=`, `history.replaceState`), so a reload within 3 hours from the same phone continues the visit (no new event, same survey question, rotation not moved); a double chip read (same IP + browser string + card within 10 s) also continues it. The no-id window is short on purpose: every iPhone on the restaurant's Wi-Fi looks like the same phone, and per-waiter counts are what we sell.
- **Diner submissions are limited per visit** (answers 30, messages 5, clicks 100 per 10 min) with a high per-IP ceiling (whole dining rooms and mobile carriers share IPs). A real complaint must never bounce.
- **Speed:** tap page under 1 second on a phone (staging: ~0.4 s server time; brand images self-hosted and compressed).

## Design (P2-F)

- **Each restaurant's design is data**: `restaurants.branding` (palette light/dark, fonts, logo or round text badge, hero photo, edge style, mode, optional page `style`: `default` or `street`). Marketing Sunflower designs it with Claude at onboarding in `database/seed-data/{slug}.php`; `branding_original` keeps that version. Keys are documented in `app/Support/Theme.php`.
- **Owners change only the safe parts** in `/admin/r/{slug}/diseno` (owner role): hero photo and logo (resized/compressed to WebP by `App\Support\BrandImage`, stored on the public disk under `storage/app/public/brand/{slug}/`, served from `/storage/...`), main colour (designer's shades or a custom one that must reach 3:1 contrast with the header in every palette; text colour picked automatically), mode (auto/light/dark), edges (wave/check/none), tagline, photo focal point. "Restaurar diseño original" copies `branding_original` back. Review links, privacy link and block rules are not design and can't be hidden from there.
- The Diseño preview (`/diseno/vista`) is the real tap page with `TapPage::response(..., preview: true)`: no event, survey rotation not advanced, posts and click beacons off, links open in a new tab.
- Bigger redesigns (palette, fonts) are a Marketing Sunflower service: edit the seed file and re-apply it, or update `branding` and `branding_original` together.
- New restaurants: `/admin/restaurantes` → "Nuevo restaurante" (super-admin) creates it with `Theme::starter()` (sunflower palette, name as badge), the default survey and one branch. Reserved slugs: `RestaurantsController::RESERVED`.

## Printed cards (P2-H)

- `/admin/r/{slug}/imprimir` (super-admin only): pick waiter cards, download the print PDF (front + back per card, bleed included). Print from **production**, where the card codes exist.
- Card art per restaurant: Tuna Azul's is built in (`database/seed-data/cards/tunaazul/`: blank front/back at 600 dpi + `layout.php`). Others upload front/back (JPG/PNG, name/QR/code areas blank) and drag the three fields into place; stored in `restaurants.card_template` + the private disk (`cards/{slug}/`).
- Code: `App\Support\CardTemplate`, `App\Services\CardArt` (GD drawing, fonts in `resources/fonts/cards/`), `App\Support\ImagePdf`, `Admin\CardPrintController`. Tests: `tests/Feature/CardPrintTest.php`. After changing it, decode the QRs of a generated PDF before printing.
- A "spare" card (`Card::spare()`) never had a waiter: only those are offered to a new waiter, since a used one may carry a printed name.
- `scripts/personalize-cards.py` is the old manual way; the admin replaces it.
- Staging has demo batch `demo-1` (5 cards, 3 assigned) to try the screens.

## Sign-in (P2-K, replaces the personal links of P2-C)

- `/entrar`: email + password → if the browser isn't a trusted device, a 6-digit code is emailed (`LoginCodeMail`; 10 min, 5 tries, one use, max 3 resends). "Confiar en este dispositivo" sets `tf_device` (encrypted, HMAC bound to user + `auth_epoch` + password hash, 30 days). Code: `App\Services\SignIn`, `Auth\LoginController`, `Admin\AccountController` (`/admin/cuenta`: change password, close other sessions).
- `users.auth_epoch` is stored in the session at sign-in; `AdminKey` signs out sessions with an old epoch or older than 12 h. Bumped by: password set/change, "Cerrar sesiones", a new invitation link, deactivation. Old personal-link sessions (no epoch) are signed out.
- `/entrar/{token}` is a **one-time "create your password" link** (GET shows the form only, so mail scanners can't use it up). Invitation 7 days, reset ("¿Olvidó su contraseña?") 60 min. Links already handed out keep their old 90-day end (migration backfill) and now lead to the password form.
- The super-admin key link `/admin?key=…` is now a first factor: it is followed by the code emailed to `TAPFLOWER_ADMIN_EMAIL`. The super-admin can also set a password via "¿Olvidó su contraseña?" and use `/entrar`.
- Limits: 6 wrong passwords per email / 30 per IP per 15 min (cache RateLimiter, hashed keys), plus route throttles. Same answer for unknown email and wrong password; dummy bcrypt check for unknown emails. New passwords: 10+ chars, letters + numbers, not containing the email name, checked against Have I Been Pwned (`TAPFLOWER_PASSWORD_LEAK_CHECK`, off in tests).
- `SecurityHeaders` on `/admin` and `/entrar`: frame-ancestors self, form-action self, nosniff, no-store, HSTS on https; `no-referrer` on token links. Session cookie is Secure when `APP_URL` is https. A CSRF 419 on these pages redirects to `/entrar`.
- `AdminKey` runs before route-model binding (`bootstrap/app.php`): signed out, every `/admin` URL redirects to `/entrar` alike; a wrong key is a 404.
- Tests: `tests/TestCase.php` overrides `actingAs()` to add the session epoch.

## Admin look per restaurant (P2-K)

- `App\Support\AdminTheme::for($restaurant)` maps `branding.colors` (light palette) to the admin's CSS variables: sidebar = header band (logos are made for it), buttons = main colour (`sun`/`sun-ink`), links/headings fall back to ink below 4.5:1. Fonts from `fonts_url` (Google Fonts only). Logo in the sidebar, phone top bar, dashboard tile and sign-in page. No petal canvas in branded mode.
- Super-admin on Marketing Sunflower pages (Restaurantes, Usuarios, Lotes, Revisar) keeps the sunflower look; on a restaurant's pages sees that restaurant's look.
- Sign-in page theme: `/entrar?r=<slug>`; remembered in the session (`login.theme`) and after sign-out.
- Phones: a script in the layout copies `<th>` labels into each cell; under 40rem `table.stack` rows become labelled cards (add class `nostack` to opt out).
- Render check without a browser login: a throwaway phpunit test in `~/tapflower-ci` that saves pages to HTML, then screenshots here (shared hosting isolates loopback per SSH session, so `php -S` + tunnel doesn't work).

## Admin access (P2-C)

- **Everything under `/admin` is gated per restaurant**: several restaurants run on this system. No access answers 404 (same as an unknown page), so one restaurant can't learn another exists.
- **Super-admin** (Marketing Sunflower): `/admin?key=TAPFLOWER_ADMIN_KEY` signs in the `is_admin` user (`TAPFLOWER_ADMIN_EMAIL`, falls back to the alert email; created on first use). Sees every restaurant plus Lotes, Revisar tarjeta and Usuarios. Changing the key signs those sessions out.
- **Restaurant users** (`users` + `restaurant_user` with a role per restaurant), created in `/admin/usuarios`:
  - `owner`: reports, messages, waiters + cards, page, branches, survey, report recipients.
  - `manager`: reports, messages, waiters + cards.
- They sign in with a **personal link** `/entrar/{token}` (48 random chars; only the SHA-256 is stored). It works for 90 days (`User::LOGIN_LINK_DAYS`). "Nuevo enlace" invalidates the old one and signs out sessions opened with it (the session remembers which link opened it); deactivating a user kills the link and their open session. The link is shown once or emailed (`LoginLinkMail`).
- Code: `App\Http\Middleware\AdminKey` (sign-in), `RestaurantAccess` (alias `restaurant.access:manage|content|admin`), `User::allows()` / `User::ABILITIES`, `Admin\UserController`, `Admin\LoginLinkController`. Nested ids (waiter, message, branch, question, card code) are also checked against the URL's restaurant.
- Tests: `tests/Feature/AdminAccessTest.php`. Every new admin route must sit in one of the `restaurant.access` groups in `routes/web.php`.

## Stack and hosting

- Laravel 13 + MariaDB on Hostinger Premium shared hosting. PHP 8.4 required (lockfile needs >= 8.4.1); the host's default CLI is older, so always use `/opt/alt/php84/usr/bin/php`.
- No long-running workers. One cron per environment runs `schedule:run` every minute (`scripts/cron.sh`): heartbeat + `tapflower:send-alerts`.
- Email: `donotreply@marketingsunflower.com` over SMTP (smtp.hostinger.com:465, smtps), configured in both `.env` files. The mailbox existed before TapFlower and may be used elsewhere: **don't reset its password.**
- Full setup and release details: `docs/deploy.md`.

### Environments

| | Staging | Production |
|---|---|---|
| Folder | `~/domains/marketingsunflower.com/tapflower-staging/` | `~/domains/marketingsunflower.com/tapflower-prod/` |
| Served at | tap-staging.marketingsunflower.com (root `public_html/tap/staging` → `tapflower-prod/public/staging` symlink → staging `public/`) | tap.marketingsunflower.com (root `public_html/tap`, a symlink to `tapflower-prod/public`) |
| Database | `u304710597_tapstaging` | `u304710597_tapprod` |
| Cron | yes (hPanel) | yes (added 2026-12-05 with the connector) |
| Mail | SMTP | SMTP |
| Admin key | owner's `.deploy/staging-admin.txt` | production `.env` only |
| Data | Tuna Azul + test data (messages marked "PRUEBA"); 3 WP1 placeholder waiters/cards deactivated; Food Park sample (`/foodpark`), Brasero, static Tuk Tuk page (`public/tuktuk/`, untracked) | Tuna Azul + batch `tunaazul-1` (20 cards), Brasero. No Food Park / Tuk Tuk (owner, 2026-12-05) |

Both live outside `public_html`, have no `.git`, and keep secrets only in their own `.env` (mode 600).

### Server and access

- SSH: 82.198.236.22, port 65002, user u304710597. Key: `.deploy/tapflower_deploy` in the owner's TapFlower folder (git-ignored; public half added in hPanel). Host `tf`: `~/.ssh/config` on the Windows PC; `.deploy/ssh_config` in the Claude Desktop sandbox (see "How to work here").
- `~/domains/marketingsunflower.com/public_html` is a git checkout of the live marketing site with `tap/` untracked; the current live tap pages are plain HTML in `public_html/tap/` (tunaazul/, foodpark/, tuktuk/). **Never run `git clean` there and don't modify that repo.**
- 8 other live domains share this account (incl. menu.tunaazul.mx). Don't touch them (searching them is also blocked).
- The Hostinger connector can manage databases, mailboxes, PHP settings, **cron jobs** (`hosting_cron-jobs_*`) and subdomains. Its File Browser keys (`hosting_files_generate-upload-url`) reach all of `~/domains/marketingsunflower.com/` (incl. `tapflower-prod`/`-staging`): upload over TUS to `{base}/api/tus/<path>`, read with `{base}/api/raw/<path>`. Ask the owner before destructive calls.
- **Without SSH (Unraid code-server session, 2026-12-05):** `~/domains/marketingsunflower.com/tf-ops/runner.sh` runs each uploaded `tf-ops/queue/*.sh` once (logs in `tf-ops/logs/`, scripts moved to `tf-ops/done/`). Add a temporary connector cron `* * * * * /bin/bash …/tf-ops/runner.sh`, upload a job, read its log a minute later, and delete the cron afterwards (it was deleted after go-live). Never put secrets in jobs; read them from `.env` on the server.

## How to work here (for agents)

- **Two ways to work:**
  - **Claude Code on the owner's Windows PC (current).** Repo at `C:\Users\limbos\Desktop\TapFlower`; Git Bash and PowerShell. `C:\Users\limbos\.ssh\config` defines host `tf` with Windows paths to the key and `known_hosts` in `.deploy/`, so `ssh tf` works directly (both shells). GitHub: `gh` CLI (`C:\Program Files\GitHub CLI\gh.exe`) signed in as lplimbos with `gh auth setup-git`, so `git push` works. Repo-local git author: Victor Riobo <lplimbos@gmail.com>.
  - **Claude Desktop device shell (`device_bash`).** Folder at `$HOME/mnt/TapFlower`. Each session: `mkdir -p ~/.ssh && cp $HOME/mnt/TapFlower/.deploy/ssh_config ~/.ssh/config && chmod 600 ~/.ssh/config`, then `ssh tf` (`.deploy/ssh_config` has that sandbox's paths). Needs the account's full network access setting ("Use the internet while making files") on, or SSH fails with "Network is unreachable". No GitHub push credentials there: push from a session clone with write access, then `git pull` in the owner's folder.
- **Tests:** `scripts/test-on-server.sh [filter]` (host `tf` from `~/.ssh/config`; `SSH_CONFIG=file` to override) uploads the committed HEAD to `~/tapflower-ci` on the server and runs the suite under PHP 8.4. A red test blocks a release.
- **Release staging:** `STAGING_SSH=tf scripts/release-staging.sh`. **Release production:** `STAGING_SSH=tf STAGING_DIR=domains/marketingsunflower.com/tapflower-prod scripts/release-staging.sh`. Only with the owner's OK. Both upload a git archive, keep `.env`, `vendor/` and `storage/`, run composer, migrate and caches.
- **Secrets:** never print them. Pass them to the server on stdin (`ssh tf 'bash script' < file`) and write them with a script, not inline `sed`. Files in `.deploy/`: `ssh_config`, `known_hosts`, `tapflower_deploy(.pub)`, `staging-admin.txt`, `prod_db_password`, `mail_password.txt`.
- **Browser:** the built-in browser has no Hostinger sign-in; hPanel pages need the owner to sign in. When the pane is hidden, screenshots can be stale: read state with `javascript_tool` / `get_page_text`.

### Lessons learned (don't repeat)

- **Brand files are linked with a content hash** (on `main`, staging and production 2026-12-11; checked: all versioned URLs on the pages (22 on staging, 8 on production) serve the same bytes as the plain file, statically through `.htaccess`, not PHP): the tap page writes `/brand/x/logo.webp` as `/brand/x/logo.<md5:8>.webp` (`App\Support\BrandAsset`, applied in `TapPage` to branding, menu link, menu and event photos); `public/.htaccess` maps it back to the file, route `brand.versioned` is the fallback. `php artisan tap:assets` (run by the release script) writes `bootstrap/cache/brand-assets.php`. So a replaced image in `public/brand/` shows at once despite the CDN. Photos *inside* a static `menu.html` (relative `fotos/…`) are not versioned: give a replaced one a new file name.
- **Hostinger's CDN (hcdn) caches redirects** (and caches static pages for hours). After go-live it kept serving the old static site's 301 `/tunaazul` → `/tunaazul/` while the app redirected back: a loop / old page. Fixes: `public/.htaccess` no longer redirects `/{slug}/` (Laravel serves it), and purge the subdomain itself: connector `hosting_cache_clear` with `domain: tap.marketingsunflower.com, scope: cdn` (purging `marketingsunflower.com` alone did not clear it). App responses are `no-cache` (DYNAMIC), so the app itself isn't cached.
- Laravel 13's CSRF middleware is `PreventRequestForgery` (`ValidateCsrfToken` is a subclass). Excluding the subclass doesn't remove it.
- Don't name a command method `context()` (clashes with `Illuminate\Console\Command::context()`).
- Laravel test requests send `Accept-Language: en-us` unless told otherwise, and cookies set with `withUnencryptedCookie` stick to later requests in the same test.
- `.env.example` has commented `# MAIL_…=` lines: when editing `.env` by key, match `^KEY=` and check for duplicates afterwards.
- `read -r` returns non-zero on input without a trailing newline (breaks `&&` chains under `set -e`).
- CSS: an element's own `display` overrides the `hidden` attribute; the page has `[hidden]{display:none!important}`. The `x-tr` component wraps text in its own `<span>`: style chips with `> span`.
- Alerts: a visit is emailed only once its newest open alert is past the 3-minute grace period (rating + message seconds apart = one email). A failed send is retried with growing waits (5 min → 8 h, 8 tries, ~16 h; `SendAlerts::RETRY_MINUTES`); after that the restaurant's Inicio dashboard shows a warning. A later message from an already-emailed visit doesn't repeat its low ratings.
- The weekly-report summary sends Claude numbers only: free-text answers and "Otro: …" texts become counts (`ReportSummarizer::input`). A failed scheduled report email is resent from the stored report (no new Claude call).
- Card batches can only be made from the admin on the server whose host matches `TAPFLOWER_CARD_URL` (`CardBatchController::cardsWorkHere`); on staging use the command with `--allow-test-url` for QA batches.
- Auto-mode blocks destructive database commands (e.g. `migrate:fresh`) and searching other domains; prefer non-destructive alternatives.
- Laravel's auth guard caches the user between requests in one test: `AdminKey` re-reads it (`refresh()`) so deactivation takes effect immediately (and in tests).
- Blade directives right after a letter (`TapFlower@if`) aren't parsed: build the string in `@php` first.
- Headless Chrome's user agent contains "HeadlessChrome", so screenshots of tap pages show no survey (bot filter). Pass a phone `--user-agent` and use `/admin/r/{slug}/diseno/vista` so no visit is recorded.
- In the Bash tool, heredocs collapse `\\` to `\`: in Python fix scripts use `chr(92)` for backslashes.
- Laravel's base `TestCase` has a public `view()` method: a private test helper named `view()` is a fatal error (the suite exits 255).
- Git Bash rewrites arguments that start with `/` (e.g. `/admin/...` in curl `-w`) into Windows paths: set `MSYS_NO_PATHCONV=1`. `.deploy/staging-admin.txt` holds a label line plus the full admin URL; extract the URL, never print it. With `MSYS_NO_PATHCONV=1`, file arguments such as curl's cookie jar must be Windows paths (`C:/…`), not `/tmp/…` (otherwise the login silently doesn't stick and admin pages return 404).
- `Restaurant::branches()` orders by position, so chaining `orderByDesc('is_default')` onto it doesn't pick the main branch; `defaultBranch()` queries without it.
- Admin links that end up in an `href` must be validated `url:http,https` (Blade escaping doesn't stop `javascript:` URLs).
- Don't put the owner's real email next to client names in test files (a privacy plugin blocks the write); tests use `example.test` addresses.

## Code map

- `app/Support/Theme.php` (theme keys, contrast, starter design), `app/Support/BrandImage.php` (upload → WebP).
- `app/Support/CardCode.php` (codes + chip/QR URLs), `app/Support/QrCode.php` (dependency-free QR encoder, SVG, verified by decoding), `app/Support/VisitToken.php` (encrypted per-visit token), `app/Support/TapLocale.php`, `app/Support/BotDetector.php`, `app/Support/RestaurantContent.php` (cleans `restaurants.content`: inline menu + event series; next vs past editions by date in the restaurant's time zone).
- `app/Services/`: `Team` (waiters + card holders, history-safe), `CardBatches` (batches + print files), `TapPage` (builds the diner page), `SurveyPlanner` (off/percent/rotate/full), `EventRecorder`, `Alerts`.
- `app/Services/Reports/`: `WeeklyReport` (the numbers + rule-based pain points), `ReportSummarizer` (Claude summary, anthropic-ai/sdk), `WeeklyReports` (store + email), `ReportLabels`. Model `Report` (`reports` table). Mail `WeeklyReportMail`; views `reports/body.blade.php` (shared by email and admin), `mail/weekly-report*.blade.php`, `admin/reports/`.
- Commands: `tap:import {slug} [--update] [--dry-run]` (restaurant from `database/seed-data/{slug}.php`), `tapflower:cards {slug} {count}`, `tapflower:cards:export {batch}`, `tapflower:send-alerts`, `tapflower:heartbeat`, `tapflower:weekly-report [slug] [--week] [--send] [--no-summary] [--scheduled]`.
- Routes (`routes/web.php`): diner routes without session/CSRF (`/{slug}`, `/c/{code}`, `/privacidad`, `POST /s/answers`, `/s/manager`, `/s/event`); `/admin` (signed-in users, see "Admin access"): `/admin/restaurantes` (super-admin: all restaurants, new restaurant), `/admin/r/{slug}/diseno` (owner design self-service + preview), `/admin` → `/admin/r/{slug}` (Inicio dashboard: this week's KPIs vs last week, 8-week trend, by-day, pain points, top waiters, pending messages; `Admin\DashboardController`), `/admin/usuarios` (super-admin), `/admin/reportes` (weekly reports; `/admin` opens it), `/admin/r/{slug}/equipo` (waiters), `/admin/r/{slug}/tarjetas` (who holds which card, disable/enable), `/admin/r/{slug}/mensajes` (manager-message inbox, mark handled), `/admin/r/{slug}/pagina` (name, menu, social, Wi-Fi, block order, overridable headings, alert emails), `/admin/r/{slug}/sucursales` (branches, review/directions links, main branch), `/admin/r/{slug}/encuesta` (survey mode + question editor; questions are deactivated, never deleted; removed choice options stay stored as `hidden`), `/admin/tarjetas` ("Lotes": batches, zip, proof sheet), `/admin/revisar` (card check: Web NFC read/write/lock + camera QR on Android Chrome, manual paste elsewhere).
- Views: `resources/views/tap/` (page, survey, manager form, icons, `menu-inline` and `events` blocks with their own CSS/JS), `privacy.blade.php`, `mail/visit-alert*.blade.php`, `admin/`. Wording in `lang/{es,en}/tap.php`.
- **Importing a restaurant** (on staging and **production** 2026-12-11 at `28f87bb`, prod DB backup `~/backups/tapprod-20261212-013424.sql.gz` + `tapprod-storage-20261212-013424.tgz`; that release also ran the `restaurant_content` migration on production. On production `tap:import santahamburguesa`/`cafetop` are refused. `tunaazul.php` and `brasero.php` were then replaced by production exports (waiters left out of the file; header comments kept)): `App\Services\RestaurantImporter` checks a seed file (slug = file name, not a route word or `public/` folder, one main branch, waiters on known branches, unique question keys) and applies it in a transaction. `php artisan tap:import {slug}` only creates; `--update` re-applies the file to an existing restaurant (overwrites admin edits to those fields; `branding_original` follows `branding`; removed questions are deactivated; existing waiters untouched); `--dry-run` lists the changes and rolls back. The seeders below now call the importer. `RestaurantsController::ROUTE_WORDS` (never a slug) vs `RESERVED` (route words + `foodpark`, `tuktuk`: hidden from "Nuevo restaurante" only). Tests: `tests/Feature/RestaurantImportTest.php`. **Environments** (on `main` 2026-12-11): every seed file lists `'environments'` (`production` and/or `staging`); the importer (and so every seeder) refuses a file on a server it doesn't list. Tuna Azul, Brasero: both; Cafe Top, Food Park, Santa Hamburguesa: staging only. `local`/`testing` import anything (`RestaurantImporter::SERVERS`, `allowedHere()`). `tap:export {slug} [--output=file] [--environments=…]` (on `main` and staging 2026-12-11) prints the restaurant from the database in the same format (`RestaurantExporter`): importer fields + `report_email`, `branding_original` if it differs, branches (inactive marked `'active' => false`), active questions, active waiters; not cards, events, answers, messages, users, card template. Warnings (stderr) list uploaded `/storage/` images, which aren't in the repo. `environments` defaults to the existing seed file's. Plan: release, then on production `php artisan tap:export tunaazul > …` (and brasero), copy the files back and review the diff before committing (the export drops the hand-written comments).
- Seeders: `RestaurantDataSeeder` (base) → `TunaAzulSeeder` (in `DatabaseSeeder`, every environment) and `FoodParkSeeder` (**staging sample only**, not in `DatabaseSeeder`; run with `php artisan db:seed --class=FoodParkSeeder --force`). Food Park's real page stays the static one until it's migrated deliberately.
- Restaurant content is **data**: `database/seed-data/tunaazul.php` (branding, links, wording, branches, survey questions and mode) is the starting point. `php artisan db:seed --force` creates a missing restaurant but **leaves an existing one alone** (the admin pages own it); `TAPFLOWER_SEED_OVERWRITE=true` re-applies the file (updates in place; removed questions are deactivated). Brand images in `public/brand/tunaazul/`.
- Admin design (`admin/layout.blade.php`): sunflower palette (CSS variables at the top), dark seed-brown sidebar, translucent cards. The background is a `<canvas id="petals">` drawn in plain JS at the bottom of the layout: a phyllotaxis sunflower (golden angle) turning slowly in a corner plus falling, tumbling petals with depth, gusts and pointer avoidance; seeded per day, paused when the tab is hidden, a still frame under `prefers-reduced-motion`. No external fonts or scripts. Page views add CSS via `@section('head')` (it lands after the layout's CSS, so it wins).
- Design follows the Tuna Azul web menu (Claude artifact "Tuna Azul Menú"): mural hero, wave edges, Bricolage Grotesque / Figtree / Yellowtail, same palette incl. dark mode.
- Tests: `tests/Feature/{Foundation,Cards,TapPage,Survey,TrackingAndAlerts,Reports,AdminTeam,AdminContent,AdminAccess,AdminDesign,RestaurantContent}Test.php`.
- `legacy/tap-site/`: snapshot of the old static tap pages (styling reference; foodpark/tuktuk still live there).
- `/robots.txt` is a route (`routes/web.php`), not a file: production disallows only `/staging/` (tap pages still send `noindex` themselves), every other environment answers `Disallow: /`. The release script deletes a stale `public/robots.txt` (tar only adds files).

### Tuna Azul setup

- Branches: **Versalles** (default; Google + Tripadvisor review links) and **Olas Altas** (Zona Romántica; phone +52 322 178 0657; review links pending, falls back to Versalles').
- Survey (owner-approved): mode `rotate`. Each diner gets ONE of: 5 ratings (wait time, welcome at the door, cleanliness, food taste, drinks taste) or yes/no "¿El mesero se presentó con su nombre?". Then an optional step: "¿Cómo nos conoció?" (with "Otro" free text) and "¿Desde cuándo nos conocen?". No comment box.
- Alerts to lplimbos@gmail.com: any 1–2 rating or any manager message, one email per visit after 3 minutes. A "No" on the waiter question is not an alert (report only).
- Wi-Fi block off. Menu: menu.tunaazul.mx.
- Header (owner, 2026-12-06): `hero_layout: background`: the mural is fixed behind the whole page and the header is compact, so menu, survey and review links show on the first screen. Set in the seed and in `branding` + `branding_original` on staging and production. Other restaurants keep the default `banner`.

### Brasero setup (2026-12-05, staging only)

- Brasero Grill & Wine, Puerto Vallarta (instagram.com/brasero.pv). Seed `database/seed-data/brasero.php`, `BraseroSeeder` (**not** in `DatabaseSeeder`). On staging at `/brasero`.
- Design from the "Cena de Posada" reel Sunflower made for them (`Sunflower/sunflower-studio/videos/brasero-posadas.*`): client's wordmark logo in white (`public/brand/brasero/logo-white.svg`, recoloured from `Clientes/brasero/menu-brunch/img/brasero-logo-dark.svg`; logos at least 2:1 get the wider `logo-wide` size on the tap page) + "GRILL & WINE" tagline, Cinzel headings, Jost body, Great Vibes script; charcoal/gold/ember, dark by default; plain-line edges; hero `public/brand/brasero/hero.webp` from the client's own photos (owner's `Desktop/brasero` folder, HEIC; IMG_3061, pulpo).
- **Confirmed (2026-12-05):** Instagram + Facebook (`brasero.pv`), address Las Americas 277, Lázaro Cárdenas, 48330 Puerto Vallarta (directions = Maps search for it), Google review link (a google.com/search link as the owner sent it, not a writereview place-ID link; swap when we have the place ID), Tripadvisor d34082302, OpenTable braseropv-puerto-vallarta.
- **Web menu:** `public/brand/brasero/menu.html` (static, self-contained; modelled on menu.tunaazul.mx: photo hero, ES/EN, sticky chips, photo cards, drink rows, spirits grid; Brasero look) + `fotos/*.webp` from the client's HEIC photos. Built from their `MENU COMIDA.pdf`: parts of page 2 are vector outlines, not text, so those lines were read from renders. All 128 prices checked against the PDF (127 from its text layer + Tacos de Picaña $240 from the render). Prices and dishes live in the `MENU` block of its script. Brand-name spellings fixed (Jim Beam, Bombay Sapphire, Bacardí, Martell, Macallan, Old Parr, 7 Leguas Reposado…); the "237 ml" printed on the chorizo tacos was dropped. OpenTable (reservations) is on the web menu only; the tap page has no reservations block. The tap page's menu link may be a web URL or a file in the restaurant's own `/brand/{slug}/` folder (`RestaurantController::updatePage`). PyMuPDF `subset_fonts()` broke glyph placement in that PDF: compare renders after any PDF change. Phone 322 133 4818 is the "Reserve" number on the menu.
- Headless Chrome on this PC: Windows scaling + a ~500 px minimum window make screenshots crop the right side. For phone-width checks load the page in a 390 px `<iframe>` and pass `--force-device-scale-factor=1`.
- **Pending from the client:** TikTok/WhatsApp, hours, alert email (now the owner's), survey questions (default template for now).
- Branding already on staging was refreshed with tinker (the seeder leaves existing restaurants alone and staging's config is cached, so `TAPFLOWER_SEED_OVERWRITE` from the shell doesn't apply).

### Cafe Top sample (2026-12-10, staging only, not yet deployed)

- CAFETOP Vallarta (cafetopvallarta.com, @cafetopvallarta): a **sample** for a prospective client; owner: "don't host it on our live site". Seed `database/seed-data/cafetop.php`, `CafeTopSeeder` (**not** in `DatabaseSeeder`; never seed it in production). Deploy = release staging, then `php artisan db:seed --class=CafeTopSeeder --force` on staging → `/cafetop`.
- Built from their website and `MENU-ESPANOL-2026-CAFETOP.pdf` (+ English PDF; image-only pages, read from renders). Logo: our vector rebuild of their PNG, cream for the espresso header (`logo-cream.svg`, 2026-12-10; a real vector from the client replaces it). Photos from their site. `hero_layout: banner` with a cappuccino photo (owner disliked the full-page background, 2026-12-10), light mode, wave edges, Fraunces / Jost / Caveat.
- Web menu `public/brand/cafetop/menu.html` (same structure as Brasero's; content in the `MENU` block). Prices from the Spanish PDF; where the English PDF differs (national beer 59/52 vs 65/55, crepe extra $15 vs $25, some ★ marks) the Spanish one wins.
- **Placeholders:** Google review link is a Google search; no Tripadvisor; no address (directions = Maps search "CAFETOP Vallarta"); no hours; default survey; alert email = owner's.

### Santa Hamburguesa sample (2026-12-10, staging only)

- Santa Hamburguesa (santahamburguesa.com, @santahamburguesa.vd; Valle Nacional 185, Valle Dorado; 322 103 2020; Mon–Sat 5:30–11 pm per Instagram, the site says 5:00): a **sample** for a prospective client. Seed `database/seed-data/santahamburguesa.php`, `SantaHamburguesaSeeder` (**not** in `DatabaseSeeder`; never seed it in production). Deploy = release staging, then `php artisan db:seed --class=SantaHamburguesaSeeder --force` on staging → `/santahamburguesa`. To re-apply the file: `config:clear`, then `TAPFLOWER_SEED_OVERWRITE=true … db:seed --class=…`, then `config:cache` (a cached config ignores the env flag).
- Owner's brief (2026-12-10): menu **on the tap page**, and show their Sunday guest-chef nights, **Santo Palomazo**, with a catalogue of past burgers ("one of the best parts of their business").
- Menu from their site's app bundle (`content.menu`); photos = square food crops of their poster images (`public/brand/santahamburguesa/menu/`). Logo = their PNG with the black turned into transparency (`logo.webp`); the Christmas variant (Santa hat) exists only at 150 px. Black header, neon red + gold, check edges, Oswald / Barlow / Allura, auto light/dark.
- **Street redesign (owner, 2026-12-14: "a street design, similar to Los Morros Bichis")**: `branding.style = street` (new theme key, `Theme::STYLES`; stylesheet `resources/views/tap/styles/street.blade.php`, loaded only for that style). Same approach as the Morros Bichis rótulo menu (made in the "Menu Creator for a Designer" project, 2026-12-04: Chicle lettering, aged paper, blue/yellow stamp cards): sign-painter headings with stacked offset shadows, aged-paper grain (inline SVG, no image), black header with star/flame doodles and a perforated edge, tagline as a tilted red pill, menu sections as perforated stamp cards (red, black, gold, paper with a double red border, by tab) with dotted price leaders and sticker photos, Santo Palomazo as a black stamp card, sticker-style cards/buttons with hard offset shadows. Santa keeps its **own** inks (black, neon red, gold) and type, distinct from Morros Bichis: Shrikhand (rótulo), Barlow Condensed (new optional `fonts.label`: names, prices, tabs), Barlow, Damion (script). Dark palette: dark ground with light worn-print specks. Under `street` the edge setting has no visible effect (the style draws its own edges).
- **All Palomazo editions are SAMPLES** (invented chefs and burgers; `sample: true` shows a "Vista de ejemplo" note). Their real editions aren't public. Before showing it as theirs, replace with their posts (date, chef, burger, description, photo).
- Next step when they sign: an admin screen for the owner to post each Sunday's edition (photo upload via `BrandImage`), and an inline-menu editor; today both come from the seed file.
- **Placeholders:** Palomazo editions and the 5:30 pm start; no WhatsApp; default survey; alert email = owner's.

## Business context

- MXN pricing: setup fee + monthly; replacement cards charged. Amounts not set. Invoices need IVA 16% + CFDI.
- Tuna Azul paid setup, pays nothing through 2027, monthly from 2028. Promised: per-waiter reporting, customizable surveys, menu, review links.
- Growth goal: 9 restaurants within ~90 days of launch; about 3 more Marketing Sunflower clients being onboarded.
- Card stock: 100 NTAG215 (MercadoLibre, ~1 week lead time); will need 150–200.
- Sales pitch: lead with the per-waiter data and the report, not the card (cards are easy to copy).

## Working rules

- **`main` is the source of truth.** Small commits that say what changed and why; push after each piece of work. Branches only for risky experiments.
- **Tests before staging; staging after every step; production only with the owner's OK** (deploys, database, mailbox, DNS, cron).
- **Never commit secrets** (`.env`, keys, passwords). They live in each server's `.env` and the owner's git-ignored `.deploy/`.
- **Don't touch anything else on the Hostinger account** (other domains, the `public_html` marketing-site repo).
- **Keep the docs true:** `docs/deploy.md` for how servers are set up; this file for status, decisions and next steps.
