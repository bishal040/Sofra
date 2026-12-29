# Sofra Local & Production Setup Guide

## Prerequisites

- PHP 8.2+ with `pdo_mysql`, `pdo_sqlite`, `gd`, `mbstring`, `openssl`, `xml`, `zip`
- Composer 2.x
- Node.js 18+ and npm
- MySQL 8.0+ (via XAMPP or Laravel Sail / Docker)
- Redis 7.x (optional locally; set `CACHE_STORE=database` and `QUEUE_CONNECTION=database` if Redis is not running)

## Option A — XAMPP Setup

1. Start **MySQL** from XAMPP Control Panel and create database `sofra`.
2. Copy `.env.example` to `.env` and configure `DB_*` credentials.
3. Install dependencies and build frontend assets:
   ```bash
   composer install
   npm install
   npm run build
   php artisan key:generate
   php artisan storage:link
   php artisan migrate:fresh --seed
   ```
4. Start the app, queue worker, and scheduler:
   ```bash
   php artisan serve
   php artisan queue:work
   php artisan schedule:work
   ```

## Option B — Laravel Sail (Docker)

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate:fresh --seed
./vendor/bin/sail npm run build
./vendor/bin/sail test
```

## Production Security Checklist (NFR-6 – NFR-10)

- Serve behind HTTPS with TLS 1.2+ (Nginx/Caddy reverse proxy) and set `SESSION_SECURE_COOKIE=true`.
- Keep `BCRYPT_ROUNDS=12` (≥ 10 per NFR-6).
- Configure real SMTP credentials (Mailgun) in `.env`.
- Optional integrations (`SOFRA_SMS_DRIVER=log`, `SOFRA_PHOTO_AI_ENABLED=false`) default safely off/log so no external keys are required.

## Optional Python + Flask AI Photo Microservice (F-17 / SRS §3.2)

The standalone stock-photo classifier lives in `services/photo_ai/app.py` and is disabled by default (`SOFRA_PHOTO_AI_ENABLED=false`). To enable it:

```bash
cd services/photo_ai
python3 -m venv .venv && source .venv/bin/activate
pip install -r requirements.txt
python app.py
```

Then set `SOFRA_PHOTO_AI_ENABLED=true` in `.env`.
