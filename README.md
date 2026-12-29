# Sofra — Sharing Meal, Serving Hope

A community surplus food redistribution web platform built for **CSE470 (Software Engineering)** using **Laravel 11.x**, following a strict monolithic **MVC + Service layer** architecture.

## Highlights & Features (F-01 – F-23)

- **Listing & Discovery:** Safety-validated listing creation with Intervention Image photo optimization (`F-01`), automated expiry & 30-day archival (`F-02`), recurring donation templates with 30-min auto-publish (`F-03`), composite-ranked search with configurable weights (`F-04`), Leaflet + OSM interactive map with ~200m household privacy pins (`F-05`), proximity watch zones (`F-06`), and 9 FDA allergen/dietary filtering with override warning (`F-22`).
- **Claims, Handoff, Volunteer & NGO:** Anti-hoarding claims with row-locked concurrency (`F-07`), 6-digit code handoff verification with 5-attempt lock (`F-08`), claim disputes & auto-suspension (`F-09`), two-code volunteer delivery (`F-13`), and nearest-neighbour NGO bulk collection routes (`F-14`).
- **Gamification & Trust:** Configurable point engine with anti-abuse withholding (`F-10`), DB-driven levels & idempotent badges (`F-11`), cached filterable leaderboard with anonymous aliases (`F-12`), exponentially-decayed mutual ratings (`F-15`), food-safety incident queue (`F-16`), and automated moderation engine (`F-17`).
- **Communication, Dashboards & Admin:** Multi-channel notification engine with quiet hours & digests (`F-18`), polling-based claim chat with contact redaction (`F-19`), Chart.js donor impact dashboard with 2.5× CO₂e factor (`F-20`), platform analytics with Maatwebsite CSV export (`F-21`), and live DB-configured admin console with audit trail (`F-23`).

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 11.x (PHP 8.2+), monolithic MVC + 15 Services + 11 Jobs |
| Frontend | Blade, Tailwind CSS, Alpine.js 3.x, Leaflet.js 1.9 + markercluster 1.5, Chart.js 4.x |
| Database / Cache | MySQL 8.0+ (SQLite supported for local/test runs), Redis 7.x |
| Approved Packages | `laravel/breeze` (Blade), `intervention/image` v3, `maatwebsite/excel` v3 |

## Quick Start

```bash
cp .env.example .env
composer install
npm install && npm run build
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve
```

Run background queue workers and the task scheduler in separate terminals:

```bash
php artisan queue:work
php artisan schedule:work
```

Run the full test suite:

```bash
php artisan test
```

See [docs/SETUP.md](docs/SETUP.md) for XAMPP / Sail instructions and [docs/DEMO.md](docs/DEMO.md) for demo login credentials and viva walkthrough.

## Team & Feature Ownership (CSE470 Section 07)

| Student ID | Name | Owned Features |
|---|---|---|
| 24301176 | Istiak Ahmmed Bishal | F-01, F-02, F-04, F-05, F-16, F-23 |
| 23201639 | Rushnan Hasin Zaman | F-03, F-06, F-18, F-19, F-22 |
| 23201412 | S.M Fahad | F-07, F-08, F-09, F-13, F-14, F-15 |
| 22201510 | M.N.U.SAMI | F-10, F-11, F-12, F-17, F-20, F-21 |
