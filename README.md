# TapFlower

NFC/QR tap system for restaurants: diner pages, per-waiter attribution, survey. Laravel 13 + MySQL on Hostinger shared hosting.

Phase 1 has no admin screens; restaurant config is loaded from `database/seed-data/*.php`.

## Local development

```sh
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
php artisan serve        # http://127.0.0.1:8000/tunaazul
php artisan test
```

Requires PHP 8.3+. Local dev and tests use SQLite; staging/production use MySQL.

## Schema

`database/migrations/*_create_tapflower_schema.php`: restaurants, waiters, cards, card_assignments (holder history; taps are credited to whoever held the card at tap time via `Card::holderAt()`), events (IPs stored only as salted hashes), survey_templates/questions/answers, alerts.

## Deploy

See [docs/deploy.md](docs/deploy.md).
