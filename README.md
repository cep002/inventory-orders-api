# Inventory & Orders REST API (Laravel + MySQL + eBay Integration)

A backend REST API built with **Laravel**, **MySQL 8**, and **Docker (Laravel Sail)** demonstrating clean inventory/order management, safe stock decrements using database transactions & row locking, eager loading, and an idempotent **eBay Fulfillment API** integration with OAuth 2.0 token refresh. Deployed live to **AWS Elastic Beanstalk + RDS MySQL** with **Sentry** exception monitoring.

## Live Demo

- **Base URL:** `http://inventory-orders-api-env.eba-vdmvvr3f.us-east-2.elasticbeanstalk.com`
- **Sample Products:** [`/api/products`](http://inventory-orders-api-env.eba-vdmvvr3f.us-east-2.elasticbeanstalk.com/api/products)
- **Sample Low-Stock Filter:** [`/api/products?low_stock=true`](http://inventory-orders-api-env.eba-vdmvvr3f.us-east-2.elasticbeanstalk.com/api/products?low_stock=true)
- **Sample Orders (eager-loaded with items):** [`/api/orders`](http://inventory-orders-api-env.eba-vdmvvr3f.us-east-2.elasticbeanstalk.com/api/orders)

## Features

- **Products API** — Paginated listing, SKU/title search, low-stock filtering (`?low_stock=true`), create, and update with validation.
- **Orders API** — Eager-loaded order details (`with('items')` to avoid N+1 queries) and transactional order creation (`DB::transaction` + `lockForUpdate()`) to prevent overselling.
- **eBay Fulfillment Integration** — Automatic OAuth 2.0 token refresh with encrypted token storage (`integration_tokens` table) and idempotent order syncing (`updateOrCreate`).
- **Automated Feature Tests** — PHPUnit test suite using `Http::fake()` so integration tests run with zero external credentials.
- **Cloud Hosting & Monitoring** — Production deployment on AWS Elastic Beanstalk & RDS MySQL 8 with real-time error tracking via Sentry.

## Cloud Deployment & Monitoring

- **Hosting:** Deployed on **AWS Elastic Beanstalk** (Single-instance EC2, PHP 8.x on Amazon Linux 2023) connected to a private **AWS RDS MySQL 8** database.
- **Routing:** Version-controlled nginx configuration (`.platform/nginx/conf.d/elasticbeanstalk/00_application.conf`) ensures Laravel front-controller routing persists across all deployments and environment updates.
- **Configuration & Secrets:** All secrets (`APP_KEY`, DB credentials, `SENTRY_LARAVEL_DSN`) are injected via Elastic Beanstalk environment properties—never committed to Git.
- **Exception Tracking:** Integrated **Sentry** (`sentry/sentry-laravel`) for real-time exception capture and stack traces in production (`APP_DEBUG=false`).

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