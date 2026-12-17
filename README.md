# Inventory & Orders REST API (Laravel + MySQL + eBay Integration)

A backend REST API built with **Laravel**, **MySQL 8**, and **Docker (Laravel Sail)** demonstrating clean inventory/order management, safe stock decrements using database transactions & row locking, eager loading, and an idempotent **eBay Fulfillment API** integration with OAuth 2.0 token refresh.

## Features

- **Products API** — Paginated listing, SKU/title search, low-stock filtering (`?low_stock=true`), create, and update with validation.
- **Orders API** — Eager-loaded order details (`with('items')` to avoid N+1 queries) and transactional order creation (`DB::transaction` + `lockForUpdate()`) to prevent overselling.
- **eBay Fulfillment Integration** — Automatic OAuth 2.0 token refresh with encrypted token storage (`integration_tokens` table) and idempotent order syncing (`updateOrCreate`).
- **Automated Feature Tests** — PHPUnit test suite using `Http::fake()` so integration tests run with zero external credentials.

## API Endpoints

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/products` | List products (supports `?search=`, `?low_stock=true`, `?per_page=`) |
| `GET` | `/api/products/{id}` | Get a single product |
| `POST` | `/api/products` | Create a new product |
| `PATCH` | `/api/products/{id}` | Update a product |
| `GET` | `/api/orders` | List orders (eager-loaded with `items`) |
| `GET` | `/api/orders/{id}` | Get a single order with line items |
| `POST` | `/api/orders` | Create a local order & safely decrement stock |
| `POST` | `/api/integrations/ebay/sync` | Trigger eBay order sync (also available via `artisan ebay:sync-orders`) |

## Quick Start (Docker / Laravel Sail)

```bash
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate --seed
```

## Running Tests

```bash
./vendor/bin/sail artisan test
```
