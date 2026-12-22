# Restaurants: setup notes

Moved out of CLAUDE.md on 2026-12-15. One section per restaurant: where its content comes from, what the owner/client confirmed, and what is still a placeholder. The seed files are in `database/seed-data/{slug}.php`, brand files in `public/brand/{slug}/`. Which servers may import each file is in its `environments` key (see `docs/features.md`).

Live in production: Tuna Azul, Brasero. Staging only (samples or not migrated): Food Park (`/foodpark`, seed `foodpark.php`, `FoodParkSeeder`), Tuk Tuk (static `public/tuktuk/` on staging, untracked), Cafe Top, Santa Hamburguesa.

## Tuna Azul

- Branches: **Versalles** (default; Google + Tripadvisor review links) and **Olas Altas** (Zona Romántica; phone +52 322 178 0657; review links pending at setup, falls back to Versalles'; Google + Tripadvisor links were later entered in production's admin, see `docs/status.md`).
- Survey (owner-approved): mode `rotate`. Each diner gets ONE of: 5 ratings (wait time, welcome at the door, cleanliness, food taste, drinks taste) or yes/no "¿El mesero se presentó con su nombre?". Then an optional step with ONE of: "¿Cómo nos conoció?" (with "Otro" free text) or "¿Desde cuándo nos conocen?". No comment box.
- Alerts to lplimbos@gmail.com: any 1–2 rating or any manager message, one email per visit after 3 minutes. A "No" on the waiter question is not an alert (report only).
- Wi-Fi block off. Menu: menu.tunaazul.mx.
- Header (owner, 2026-12-06): `hero_layout: background`: the mural is fixed behind the whole page and the header is compact, so menu, survey and review links show on the first screen. Set in the seed and in `branding` + `branding_original` on staging and production. Other restaurants keep the default `banner`.

## Brasero (set up 2026-12-05; in production since the go-live that day)

- Brasero Grill & Wine, Puerto Vallarta (instagram.com/brasero.pv). Seed `database/seed-data/brasero.php`, `BraseroSeeder` (**not** in `DatabaseSeeder`; its class comment still says "staging only"). On staging and production at `/brasero`. Its seed file was replaced by a production export on 2026-12-11.
- Design from the "Cena de Posada" reel Sunflower made for them (`Sunflower/sunflower-studio/videos/brasero-posadas.*`): client's wordmark logo in white (`public/brand/brasero/logo-white.svg`, recoloured from `Clientes/brasero/menu-brunch/img/brasero-logo-dark.svg`; logos at least 2:1 get the wider `logo-wide` size on the tap page) + "GRILL & WINE" tagline, Cinzel headings, Jost body, Great Vibes script; charcoal/gold/ember, dark by default; plain-line edges; hero `public/brand/brasero/hero.webp` from the client's own photos (owner's `Desktop/brasero` folder, HEIC; IMG_3061, pulpo).
- **Confirmed (2026-12-05):** Instagram + Facebook (`brasero.pv`), address Las Americas 277, Lázaro Cárdenas, 48330 Puerto Vallarta (directions = Maps search for it), Google review link (a google.com/search link as the owner sent it, not a writereview place-ID link; swap when we have the place ID), Tripadvisor d34082302, OpenTable braseropv-puerto-vallarta.
- **Web menu:** `public/brand/brasero/menu.html` (static, self-contained; modelled on menu.tunaazul.mx: photo hero, ES/EN, sticky chips, photo cards, drink rows, spirits grid; Brasero look) + `fotos/*.webp` from the client's HEIC photos. Built from their `MENU COMIDA.pdf`: parts of page 2 are vector outlines, not text, so those lines were read from renders. All 128 prices checked against the PDF (127 from its text layer + Tacos de Picaña $240 from the render). Prices and dishes live in the `MENU` block of its script. Brand-name spellings fixed (Jim Beam, Bombay Sapphire, Bacardí, Martell, Macallan, Old Parr, 7 Leguas Reposado…); the "237 ml" printed on the chorizo tacos was dropped. OpenTable (reservations) is on the web menu only; the tap page has no reservations block. The tap page's menu link may be a web URL or a file in the restaurant's own `/brand/{slug}/` folder (`RestaurantController::updatePage`). PyMuPDF `subset_fonts()` broke glyph placement in that PDF: compare renders after any PDF change. Phone 322 133 4818 is the "Reserve" number on the menu.
- **Pending from the client:** TikTok/WhatsApp, hours, alert email (now the owner's), survey questions (default template for now).
- Branding already on staging was refreshed with tinker (the seeder leaves existing restaurants alone and staging's config is cached, so `TAPFLOWER_SEED_OVERWRITE` from the shell doesn't apply).

## Cafe Top sample (2026-12-10, staging only)

- Until 2026-12-10 this said "not yet deployed". Later sessions report it on staging and kept out of production; the owner still has to decide whether it ever goes to production.

- CAFETOP Vallarta (cafetopvallarta.com, @cafetopvallarta): a **sample** for a prospective client; owner: "don't host it on our live site". Seed `database/seed-data/cafetop.php`, `CafeTopSeeder` (**not** in `DatabaseSeeder`; never seed it in production). Deploy = release staging, then `php artisan db:seed --class=CafeTopSeeder --force` on staging → `/cafetop`.
- Built from their website and `MENU-ESPANOL-2026-CAFETOP.pdf` (+ English PDF; image-only pages, read from renders). Logo: our vector rebuild of their PNG, cream for the espresso header (`logo-cream.svg`, 2026-12-10; a real vector from the client replaces it). Photos from their site. `hero_layout: banner` with a cappuccino photo (owner disliked the full-page background, 2026-12-10), light mode, wave edges, Fraunces / Jost / Caveat.
- Web menu `public/brand/cafetop/menu.html` (same structure as Brasero's; content in the `MENU` block). Prices from the Spanish PDF; where the English PDF differs (national beer 59/52 vs 65/55, crepe extra $15 vs $25, some ★ marks) the Spanish one wins.
- **Placeholders:** Google review link is a Google search; no Tripadvisor; no address (directions = Maps search "CAFETOP Vallarta"); no hours; default survey; alert email = owner's.

## Santa Hamburguesa sample (2026-12-10, staging only)

- Santa Hamburguesa (santahamburguesa.com, @santahamburguesa.vd; Valle Nacional 185, Valle Dorado; 322 103 2020; Mon–Sat 5:30–11 pm per Instagram, the site says 5:00): a **sample** for a prospective client. Seed `database/seed-data/santahamburguesa.php`, `SantaHamburguesaSeeder` (**not** in `DatabaseSeeder`; never seed it in production). Deploy = release staging, then `php artisan db:seed --class=SantaHamburguesaSeeder --force` on staging → `/santahamburguesa`. To re-apply the file: `config:clear`, then `TAPFLOWER_SEED_OVERWRITE=true … db:seed --class=…`, then `config:cache` (a cached config ignores the env flag).
- Owner's brief (2026-12-10): menu **on the tap page**, and show their Sunday guest-chef nights, **Santo Palomazo**, with a catalogue of past burgers ("one of the best parts of their business").
- Menu from their site's app bundle (`content.menu`); photos = square food crops of their poster images (`public/brand/santahamburguesa/menu/`). Logo = their PNG with the black turned into transparency (`logo.webp`); the Christmas variant (Santa hat) exists only at 150 px. Black header, neon red + gold, check edges, Oswald / Barlow / Allura, auto light/dark.
- **All Palomazo editions are SAMPLES** (invented chefs and burgers; `sample: true` shows a "Vista de ejemplo" note). Their real editions aren't public. Before showing it as theirs, replace with their posts (date, chef, burger, description, photo).
- Next step when they sign: an admin screen for the owner to post each Sunday's edition (photo upload via `BrandImage`), and an inline-menu editor; today both come from the seed file.
- **Placeholders:** Palomazo editions and the 5:30 pm start; no WhatsApp; default survey; alert email = owner's.
