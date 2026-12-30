<p align="center">
  <img src="docs/assets/ayar-banner.png" alt="Ayar: live gold and silver prices, and a shop" width="100%">
</p>

<p align="center">
  <img src="docs/assets/ayar-logo.png" alt="AYAR logo" width="260">
</p>

<h1 align="center">Ayar (عیار)</h1>

<p align="center">
  <b>Live gold and silver prices, a price-locked shop, and a full admin panel.</b><br>
  The site behind <a href="https://ayarshemsh.ir">ayarshemsh.ir</a>.
</p>

<p align="center">
  <img alt="Laravel 12" src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white">
  <img alt="PHP 8.4" src="https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white">
  <img alt="Filament 4" src="https://img.shields.io/badge/Filament-4-F59E0B">
  <img alt="Next.js 15" src="https://img.shields.io/badge/Next.js-15-000000?logo=nextdotjs&logoColor=white">
  <img alt="TypeScript" src="https://img.shields.io/badge/TypeScript-5-3178C6?logo=typescript&logoColor=white">
  <img alt="PostgreSQL 16" src="https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white">
  <img alt="Redis" src="https://img.shields.io/badge/Redis-7-DC382D?logo=redis&logoColor=white">
  <img alt="Docker" src="https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white">
  <img alt="License: AGPL v3" src="https://img.shields.io/badge/License-AGPL_v3-blue.svg">
  <img alt="Tests" src="https://img.shields.io/badge/tests-Pest-8B5CF6">
</p>

---

## ✨ Features

- **Live prices** for gold (18k, 24k, coins) and silver, refreshed from several market sources with a pricing engine that adds wages and fees.
- **Interactive charts** with candles and a price calculator.
- **Price-locked checkout.** A cart price is locked for a short window, then paid through a payment gateway (Zibal or Zarinpal).
- **SMS sign-in** with one-time codes, plus customer accounts and order history with invoices.
- **Price alerts** that notify users when a metal crosses their target.
- **Sell requests** from customers, handled in the admin.
- **Blog and content** with categories, managed in the admin.
- **Admin panel** (Filament 4) with a live dashboard, KPIs, order and product tools, CSV export, a command palette (<kbd>Ctrl</kbd> + <kbd>K</kbd>), light and dark themes, and a system page for health, cache and backups.

## 🧭 How it works

```mermaid
flowchart LR
    subgraph Sources["Market sources"]
        S1[Nobitex]
        S2[GoldAPI / Metalprice]
        S3[nerkh.io]
    end

    subgraph Backend["Backend · Laravel 12"]
        F[Scheduler + Horizon jobs] --> P[Pricing engine<br/>wages · fees · overrides]
        P --> C[(Redis cache)]
        P --> DB[(PostgreSQL 16)]
        API[REST API /api/v1] --> C
        ADM[Filament admin] --> DB
        RV[Reverb WebSockets]
    end

    subgraph Frontend["Frontend · Next.js 15"]
        UI[Shop, prices, charts, account]
    end

    Sources --> F
    C --> API
    API --> UI
    P -- price changed --> RV
    RV -- live ticks --> UI
    UI -- lock price --> API
    API -- checkout --> PAY[Zibal / Zarinpal]
    PAY -- callback --> API
```

## 🧱 Tech stack

| Layer | Tools |
|---|---|
| Backend | Laravel 12, PHP 8.4, Sanctum, Horizon, Reverb, Pest |
| Admin | Filament 4, Livewire 3, Tailwind 4, Chart.js |
| Frontend | Next.js 15, React, TypeScript, Chart.js |
| Data | PostgreSQL 16, Redis 7 |
| Ops | Docker Compose, Nginx, Horizon, Reverb |

## 🚀 Getting started

### With Docker (production stack)

`docker-compose.yml` runs the production stack: app, Reverb, Horizon, scheduler, web, Postgres, Redis and Nginx. It publishes no host ports and expects a reverse proxy on the `npm_default` network, so for local work use the development steps below.

```bash
cp backend/.env.example backend/.env   # then fill in the secrets
# create a .env next to docker-compose.yml with DB_PASSWORD, REDIS_PASSWORD and REVERB_APP_KEY
docker compose up -d --build
docker compose exec app php artisan migrate --force
```

### Local development

```bash
# Backend
cd backend
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
composer dev            # server, queue, logs and Vite together

# Frontend
cd frontend
npm install
npm run dev
```

### Run the tests

```bash
cd backend
php artisan test
```

## 📁 Repository layout

```text
.
├── backend/        Laravel API, Filament admin, pricing engine, jobs
├── frontend/       Next.js site, shop, price charts and account pages
├── deploy/         Nginx config and deploy scripts
├── docker-compose.yml
└── docs/assets/   Logo and cover
```

## 🔐 Security

- Secrets live only in `.env` files, which are git-ignored. Only `.env.example` files are committed, and they hold no real values.
- Payment and API keys are read from the environment.
- The admin panel is only open to users with the `is_admin` flag.

## 📄 License

This project is licensed under the [GNU Affero General Public License v3.0](LICENSE) (AGPL-3.0). If you run a modified version of this software as a network service, you must offer its source code to its users.
