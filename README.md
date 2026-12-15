# Ayar (ayarshemsh.ir)

Live gold and silver prices and an online shop for gold and silver bars, for Zar Sim Ayar Damavand.
Phase 1 covers price collection, the pricing engine, the home, prices and chart pages, the calculator, and the price admin.
Phase 2 adds the shop: products priced live, SMS sign-in, a price-locked checkout, online payment, invoices and the shop admin.

| Folder | What it is |
|---|---|
| `backend/` | Laravel 12: price collection, `PricingEngine`, API `/api/v1`, Reverb, Filament admin at `/admin` |
| `frontend/` | Next.js 15 (App Router, TypeScript, Tailwind 4, shadcn/ui RTL), Persian and right-to-left |
| `relay/` | Cloudflare Worker outside Iran that fetches foreign price APIs for the server |
| `infra/`, `docker-compose.yml` | Nginx config and the Compose file for the server (not yet run, see below) |

## How a price is made

1. **Collect.** `prices:refresh` runs every 15 seconds and fetches each source whose interval has passed (`price_sources`). Each adapter in `backend/app/Pricing/Adapters` returns symbol, price and time.
2. **Resolve.** `QuoteResolver` keeps only fresh quotes. With three or more sources, it drops any quote too far from their median. The source with the best priority wins. When nothing is fresh, the latest value is used and marked stale.
3. **Compute.** `PricingEngine` builds every price from the formulas in the architecture document: gram = ounce × USDT ÷ 31.1035, then purity × (1 + bubble), havaleh, shot, buy spreads, and gold 18 (Iranian source first, formula as fallback). An admin's manual price wins, and the prices built on it follow.
4. **Publish.** The snapshot goes to Redis. Changed prices are written as ticks and hourly/daily candles in Postgres and pushed over Reverb on the public `prices` channel. The frontend never computes a price; even the calculator asks the API.

### Sources (all checked live on 2026-12-15)

| Source | Gives | Key |
|---|---|---|
| gold-api.com | gold and silver ounce, live | none |
| Nobitex (`apiv2.nobitex.ir`) | USDT/IRT | none |
| PriceDB (`api.priceto.day`, from tgju, every 30 min) | dollar, euro, pound, dirham, USDT, gold 18/24, mesghal, Emami coin, ounces, and daily history since 2023-11-28 | none |
| MetalpriceAPI, GoldAPI.io | ounce backups | `METALPRICEAPI_KEY`, `GOLDAPI_KEY`; disabled until a key is set; not yet tested with a real key |

XAUS, named in the architecture document, could not be found, so gold-api.com takes its place. BRSAPI, Nerkh.io and Navasan have no adapters yet.

## Run locally

Needs PHP 8.3+, Composer, Node 22.11+, pnpm, PostgreSQL and Redis.

```bash
cd backend && composer install && cp .env.example .env && php artisan key:generate
```

```bash
createdb ayar && createdb ayar_test
```

```bash
cd backend && php artisan migrate --seed && php artisan prices:refresh --force && php artisan prices:backfill
```

```bash
cd backend && php artisan ayar:admin you@example.com "Your name"
```

Then start the four processes (the `.claude/launch.json` entries `api`, `reverb` and `web` do the same):

```bash
cd backend && php artisan serve
```

```bash
cd backend && php artisan reverb:start
```

```bash
cd backend && php artisan schedule:work
```

```bash
cd frontend && pnpm install && cp .env.example .env.local && pnpm dev
```

Site: http://localhost:3000 · Admin: http://localhost:8000/admin · API: http://localhost:8000/api/v1/prices

Set `NEXT_PUBLIC_REVERB_APP_KEY` in `frontend/.env.local` to `REVERB_APP_KEY` from `backend/.env`.

## Useful commands

| Command | Does |
|---|---|
| `php artisan prices:refresh [--force]` | Fetch due sources, compute, store, broadcast |
| `php artisan prices:backfill [--from=2023-11-28] [--overwrite]` | Daily candles from PriceDB history, run through today's coefficients |
| `php artisan prices:prune --days=90` | Delete old ticks (candles stay) |
| `php artisan db:backup --keep=14` | `pg_dump` to `storage/app/backups`, runs daily at 04:00 |
| `php artisan orders:expire` | Cancel orders unpaid after `order.pending_minutes` and return their stock (runs every 5 minutes) |
| `./vendor/bin/pest` | Backend tests (use the `ayar_test` database) |

## API (v1)

- `GET /api/v1/prices`: every visible price with change vs. yesterday's close, bubble, origin (`source`, `formula`, `manual`), age, stale flag and a 30-day sparkline
- `GET /api/v1/prices/{slug}`
- `GET /api/v1/candles/{slug}?interval=1d|1h&range=1w|1m|3m|6m|1y|all`
- `GET /api/v1/calculator?slug=silver-999-9&grams=100`

Shop:

- `GET /api/v1/products?metal=&make=&min_weight=&max_weight=&sort=price|-price|weight|-weight&ids=`, `GET /api/v1/products/{slug}` (with the price breakdown), `GET /api/v1/brands`
- `POST /api/v1/auth/otp {mobile}`, `POST /api/v1/auth/verify {mobile, code}` → Sanctum token (30 days)
- With the token: `GET|PUT /api/v1/me`, `POST /api/v1/checkout/lock`, `POST /api/v1/checkout/orders`, `GET /api/v1/orders`, `GET /api/v1/orders/{code}`, `GET /api/v1/orders/{code}/invoice` (PDF)
- `GET|POST /api/v1/payments/callback`: the gateway returns the customer here

Rate limits: 120 requests per minute per IP for the public API, 10 per minute per IP for sign-in, one SMS code per number per minute and ten per IP per hour, five wrong codes void a code.

## The shop

- **Price of a bar** = round(weight × per-gram rate of the same metal and purity × (1 + making charge) + fixed fee), rounded to `round.product`. Silver uses the silver price of its purity; gold 995 and up uses gold 24, gold 750 uses gold 18. Prices are never stored on the product; they follow the live rate.
- **Price lock**: at checkout the cart is priced and held for `lock.ttl_seconds` (5 minutes). If the base rate moves more than `lock.max_move` (2%) before the customer pays, they are shown the new price.
- **Stock** is reserved when the order is created and returned if the payment fails or the order is left unpaid.
- **Payment** goes through shetabit/payment (`PAYMENT_GATEWAY=zibal` or `zarinpal`). An order is paid only after the server verifies the payment with the gateway. If the gateway's answer is unclear (timeout, odd response), the order is held with the payment "under review" and is not cancelled; an admin can re-check it from the order page.
- **Each order line keeps for ever** the unit price, the per-gram rate and the reference rate (silver 999.9 or gold 24) at the time of purchase.
- **SMS** (`SMS_DRIVER=log|kavenegar|melipayamak`): sign-in code, order paid (to the customer), new order (to `SMS_ADMIN_MOBILES`). Locally the codes are written to `storage/logs/laravel.log`. The templates (`otp`, `order_paid`, `admin_new_order`) must be approved in the SMS provider's panel first.
- **Invoice**: PDF made with mPDF and Vazirmatn, available to the customer once the order is paid.
- The 8 products seeded by `ShopSeeder` are samples from the mockup, marked "نمونه". Replace them with the real catalogue in the admin.

## Admin (`/admin`)

- **Manual prices**: set a price for any instrument, until a time or locked with no end
- **Coefficients**: bubble per purity, havaleh, shot and raw offsets, buy spreads, rounding, outlier tolerance
- **Price sources**: enable, priority, interval, stale time, relay, health, "fetch now"
- **Instruments**: names, order, visibility, ticker and calculator
- **Change log**: who changed which price, coefficient or source, with before and after

Saving a manual price or a coefficient recomputes and broadcasts at once.

Shop: **Orders** (status, buyer, items with the rates at purchase, invoice, re-check of a payment under review), **Products** (weight, purity, making charge, fixed fee, stock, photos, live price column), **Brands**, **Users**. Shop settings (lock time, allowed market move, payment window) are under coefficients, group "فروشگاه".

## Deployment

`docker-compose.yml` runs Nginx, Next.js, php-fpm, Reverb, Horizon, the scheduler, Postgres 16 and Redis on one server in Iran. Deploy `relay/` to Cloudflare and set `RELAY_URL` and `RELAY_SECRET` (see `relay/README.md`).
Docker was not available on the development machine, so the Compose file and Dockerfiles have not been built or run yet.
