# Taimoor Lace POS

A **fabric lace shop Point of Sale** prototype — white UI, rich dark blue accents, built for client review. No backend; all interactions are demo-only.

## Run locally

```bash
cd /Users/mub/Projects/taimoor
python3 -m http.server 8080
```

Open **http://localhost:8080** → login with any 4-digit PIN → lands on POS checkout.

## Design

- **White layout** with soft gray page background
- **Dark rich blue** (`#1E3A8A`) buttons and active states
- **Rounded cards** (28px) with layered shadows
- **DM Sans** typography

## Features

| Page | What it does |
|------|----------------|
| **Login** | PIN entry → POS |
| **POS** | 3-step checkout, live search, barcode scan demo, 3-level browse, fixed cart, cash pay + receipt |
| **Products** | Catalog tree + 5-step add-product wizard with categories |
| **Dashboard** | KPIs, quick actions, low stock |
| **Inventory / Sales / Customers / Reports / Settings** | Demo operational screens |

## Product model

```
Main Product → Color Variation → SKU (width, price, stock in meters)
```

Categories: Guipure, Chantilly, Embroidery, Cord, Border (extendable in wizard).

## Files

```
css/styles.css    Design system
js/data.js        Catalog & categories
js/app.js         All app logic
*.html            Pages
```

## Stack

Plain HTML + CSS + JavaScript. No build step, no dependencies.
