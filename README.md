# Taimoor Lace POS

Fabric lace shop **Point of Sale** — sold by meter, cash only. Laravel app with Blade views and the same dark navy / gold UI from the static prototype.

## Run locally

```bash
cd /Users/mub/Projects/taimoor
composer install   # first time only
cp .env.example .env && php artisan key:generate   # first time only
php artisan serve
```

Open **http://127.0.0.1:8000/** for the public lace catalog, or **http://127.0.0.1:8000/login** for staff POS:

| Cashier | PIN |
|---------|-----|
| Admin — Taimoor | `1234` |
| Sara Ahmed | `5678` |
| Ali Khan | `9999` |

### Seed demo data

```bash
php artisan migrate:fresh --seed
```

Seeds the lace catalog (15 SKUs), 3 cashiers, 4 customers, and sample sales/orders.

### Offline sync

The POS works offline after the first visit:

- **Catalog** cached in the browser (IndexedDB)
- **Open carts** saved locally across refresh
- **Completed sales** queued offline and synced to the server when back online
- Status pill in the POS header: **Online**, **Offline**, or **N to sync**
- Click the status pill or sync icon to sync manually

## Routes

| URL | Page |
|-----|------|
| `/` | Public shop catalog |
| `/login` | Staff PIN login |
| `/pos` | Sales / checkout |
| `/dashboard` | KPIs |
| `/products` | Catalog + add-product wizard |
| `/customers`, `/sales`, `/inventory`, `/reports`, `/settings` | Admin screens |

All pages except login require session auth (middleware `pos.auth`).

## Design

- **Sidebar:** navy `#1A1C2E`, gold `#C5A059`, TAIMOOR / LACE POS branding
- **POS:** product grid + fixed cart, gold Checkout (F2) / Hold (F3)
- **Checkout:** Preview → Payment → Complete (print + WhatsApp)
- **Font:** DM Sans

## Product model

```
Main Product → Color Variation → SKU (width, price, stock in meters)
```

Catalog lives in `public/js/data.js` (demo data).

## Project layout

```
app/Http/Controllers/     Auth + page controllers
resources/views/            Blade layouts & pages
public/css/styles.css       Design system
public/js/data.js           Catalog
public/js/app.js            POS, cart, checkout logic
legacy/                     Original static HTML prototype
```

## Stack

Laravel 12 · PHP 8.2+ · Blade · plain CSS/JS (no build step)
