# Order Management API

A small Order Management REST API built with **Laravel 10**, **PHP 8.2+**, **MySQL** and **Laravel Sanctum**.

## Progress

| # | Feature | Status |
|---|---------|--------|
| 1 | Auth (register / login, Sanctum tokens, `admin` & `customer` roles) | Done |
| 2 | Products (admin CRUD + soft delete, customer listing with search & pagination) | Done |
| 3 | Orders (transactional stock reduction with row locking, enum status) | Done |
| 4 | Queued order-confirmation email (3 retries) | Done |
| 5 | Payment webhook (HMAC-SHA256 signature, idempotent) | Done |
| 6 | Admin report (top 5 products by quantity sold) | Done |
| 7 | Scheduled command (cancel stale pending orders, restore stock) | Done |

## Requirements

- PHP 8.2+
- Composer 2
- MySQL 5.7+ / MariaDB 10.4+ (e.g. XAMPP)

## Setup

```bash
# 1. Install dependencies
composer install

# 2. Environment
cp .env.example .env
php artisan key:generate
```

3. Create the databases (one for the app, one for the test suite):

```sql
CREATE DATABASE lv_order_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE lv_order_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

4. Set the DB credentials in `.env` (`DB_DATABASE=lv_order_management`, `DB_USERNAME`, `DB_PASSWORD`). Make sure these are set too:

```env
QUEUE_CONNECTION=database
MAIL_MAILER=log
PAYMENT_WEBHOOK_SECRET=change-me-to-a-long-random-string
```

```bash
# 5. Migrate and seed
php artisan migrate --seed

# 6. Serve
php artisan serve

# 7. Start a queue worker in a second terminal (sends the order-confirmation emails)
php artisan queue:work

# 8. (Production / cron) run the Laravel scheduler every minute
# * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

The API is now available at `http://127.0.0.1:8000/api`.

## Postman collection

Import [`postman/Order_Management_API.postman_collection.json`](postman/Order_Management_API.postman_collection.json) into Postman.

| Collection variable | Default | Purpose |
|---------------------|---------|---------|
| `baseUrl` | `http://127.0.0.1:8000` | API base URL |
| `adminToken` | *(auto)* | Set by **Login (Admin)** test script |
| `customerToken` | *(auto)* | Set by **Login (Customer)** test script |
| `productId` | `1` | Used in product/order requests |
| `orderId` | `1` | Used in order show & webhook |
| `transactionId` | `txn_postman_001` | Webhook idempotency key |
| `webhookSecret` | `local-webhook-secret-change-me` | Must match `PAYMENT_WEBHOOK_SECRET` |

**Suggested flow:** Login (Admin) → Login (Customer) → List Products → Place Order → Payment Webhook → Top Products Report. Webhook requests auto-compute `X-Signature` via a pre-request script.

Without a running worker, orders are still placed normally; the confirmation jobs simply wait in the `jobs` table until a worker starts. With `MAIL_MAILER=log`, sent emails are written to `storage/logs/laravel.log`.

### Seeded accounts

| Role | Email | Password |
|------|-------|----------|
| admin | `admin@example.com` | `password` |
| customer | `customer1@example.com` | `password` |
| customer | `customer2@example.com` | `password` |

Public registration always creates a **customer**; admins are created only via seeders.

The seeder also creates 27 products (23 active, 4 inactive), including `SKU-HUB-001` with a stock of **1** for testing concurrent orders, and 3 orders per customer (placed through `OrderService`, so stock is reduced consistently).

## Running tests

Tests run against the MySQL database `lv_order_management_test` (configured in `phpunit.xml`). MySQL is used instead of SQLite so that row locking behaves like production.

```bash
php artisan test
```

## Authentication

All protected endpoints require a Sanctum token:

```
Authorization: Bearer <token>
Accept: application/json
```

## Endpoints

### Auth

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/auth/register` | Public (throttled 10/min) | Register a customer, returns a token |
| POST | `/api/auth/login` | Public (throttled 10/min) | Login, returns a token |
| POST | `/api/auth/logout` | Bearer token | Revoke the current token |
| GET | `/api/auth/me` | Bearer token | Current user profile |

**Register** — `POST /api/auth/register`

```json
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "password": "secret123",
  "password_confirmation": "secret123"
}
```

**Login** — `POST /api/auth/login`

```json
{
  "email": "admin@example.com",
  "password": "password"
}
```

**Response** (register `201`, login `200`):

```json
{
  "data": {
    "user": { "id": 1, "name": "Admin User", "email": "admin@example.com", "role": "admin", "created_at": "2026-11-29T08:00:00+00:00" },
    "token": "1|xxxxxxxxxxxxxxxx",
    "token_type": "Bearer"
  }
}
```

### Products

All product endpoints require a Bearer token.

| Method | Endpoint | Admin | Customer | Description |
|--------|----------|-------|----------|-------------|
| GET | `/api/products` | All products | Active only | Paginated list, searchable |
| GET | `/api/products/{id}` | Any product | Active only (inactive → 404) | Single product |
| POST | `/api/products` | Yes | 403 | Create product |
| PUT/PATCH | `/api/products/{id}` | Yes | 403 | Update product (partial updates allowed) |
| DELETE | `/api/products/{id}` | Yes (soft delete) | 403 | Soft-delete product, returns `204` |

**List query parameters** — `GET /api/products?search=mouse&per_page=10&page=2`

| Param | Type | Description |
|-------|------|-------------|
| `search` | string | Matches **name or SKU** (partial, case-insensitive) |
| `per_page` | int 1–100 | Default `15` |
| `page` | int | Page number |
| `status` | `active` \| `inactive` | **Admin only**; ignored for customers |

**Create** — `POST /api/products`

```json
{
  "name": "Gaming Monitor",
  "sku": "SKU-MON-001",
  "price": 199.99,
  "stock_quantity": 15,
  "status": "active"
}
```

Validation: `sku` is unique (including soft-deleted products), `price` ≥ 0.01 with max 2 decimals, `stock_quantity` ≥ 0, `status` is `active` or `inactive` (default `active`).

**Product response:**

```json
{
  "data": {
    "id": 1,
    "name": "Gaming Monitor",
    "sku": "SKU-MON-001",
    "price": "199.99",
    "stock_quantity": 15,
    "in_stock": true,
    "status": "active",
    "created_at": "2026-11-29T08:00:00+00:00",
    "updated_at": "2026-11-29T08:00:00+00:00"
  }
}
```

`price` is returned as a string to preserve decimal precision. `updated_at` is only included for admins. List responses also include Laravel's standard `links` and `meta` pagination blocks.

### Orders

All order endpoints require a Bearer token.

| Method | Endpoint | Admin | Customer | Description |
|--------|----------|-------|----------|-------------|
| GET | `/api/orders` | All orders | Own orders only | Paginated (`per_page` 1–100, default 15), items included |
| GET | `/api/orders/{id}` | Any order | Own only (others → **403**) | Single order with items |
| POST | `/api/orders` | 403 | Yes | Place an order, returns `201` |

**Place order** — `POST /api/orders`

```json
{
  "items": [
    { "product_id": 1, "quantity": 3 },
    { "product_id": 2, "quantity": 2 }
  ]
}
```

Rules: 1–50 items, each `product_id` at most once, `quantity` 1–1000. The product must exist, be active and have enough stock — otherwise **422**:

```json
{
  "message": "Insufficient stock for SKU-HUB-001. Available: 0.",
  "errors": {
    "items.0.quantity": ["Insufficient stock for SKU-HUB-001. Available: 0."]
  }
}
```

**Order response:**

```json
{
  "data": {
    "id": 10,
    "user_id": 2,
    "status": "pending",
    "total": "256.97",
    "items": [
      { "id": 21, "product_id": 1, "product_name": "Wireless Mouse", "product_sku": "SKU-MOUSE-001", "unit_price": "25.99", "quantity": 3, "line_total": "77.97" },
      { "id": 22, "product_id": 2, "product_name": "Mechanical Keyboard", "product_sku": "SKU-KEYB-001", "unit_price": "89.50", "quantity": 2, "line_total": "179.00" }
    ],
    "paid_at": null,
    "cancelled_at": null,
    "created_at": "2026-11-29T08:00:00+00:00"
  }
}
```

Order status is the PHP enum `App\Enums\OrderStatus`: `pending`, `paid`, `cancelled`, `shipped`. New orders start as `pending`.

#### Order confirmation email (queued job)

After an order is committed, `OrderService` dispatches `App\Jobs\SendOrderConfirmationEmail`, which sends `App\Mail\OrderConfirmationMail` (a Markdown email listing the items and total) to the customer.

| Setting | Value |
|---------|-------|
| Queue driver | `database` (`jobs` table) |
| `$tries` | **3** (initial attempt + 2 retries, then moved to `failed_jobs`) |
| `$backoff` | `[10, 60]` seconds before attempt 2 and 3 |
| `$timeout` | 30 seconds |
| Order deleted before the job runs | job is silently discarded (`$deleteWhenMissingModels`) |
| After final failure | `failed()` writes an error to the log; the job can be re-run with `php artisan queue:retry all` |

The job is dispatched **after** the database transaction commits, so a worker can never see an order that does not exist yet, and an order that is rolled back (e.g. 422 insufficient stock) sends no email.

Useful commands:

```bash
php artisan queue:work            # process jobs
php artisan queue:failed          # list permanently failed jobs
php artisan queue:retry all       # re-queue failed jobs
```

### Scheduled maintenance

**Command:** `php artisan orders:cancel-stale-pending`

| Option | Default | Description |
|--------|---------|-------------|
| `--minutes` | `30` | Cancel `pending` orders older than this many minutes |

What it does (Eloquent + row locks, one transaction per order):

1. Finds `pending` orders with `created_at` older than the threshold.
2. Locks each order and its product rows (`lockForUpdate`, products sorted by id).
3. Skips orders that are no longer `pending` (e.g. paid via webhook while waiting).
4. **Increments** `products.stock_quantity` for every line item.
5. Sets order `status` → `cancelled` and `cancelled_at` → now.

Registered in `app/Console/Kernel.php` to run **`everyMinute()`** with `withoutOverlapping()`.

```bash
# Run once manually
php artisan orders:cancel-stale-pending

# Inspect the schedule
php artisan schedule:list
```

### Admin reports

Admin-only (Bearer token + `role: admin`).

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/admin/reports/top-products` | Top **5** products by quantity sold in a date range |

**Query parameters**

| Param | Required | Format | Description |
|-------|----------|--------|-------------|
| `from` | Yes | `Y-m-d` | Range start (inclusive, start of day) |
| `to` | Yes | `Y-m-d` | Range end (inclusive, end of day); must be ≥ `from` |

Example: `GET /api/admin/reports/top-products?from=2026-06-01&to=2026-06-30`

**Response `200`**

```json
{
  "data": {
    "from": "2026-06-01",
    "to": "2026-06-30",
    "products": [
      { "product_id": 1, "name": "Wireless Mouse", "sku": "SKU-MOUSE-001", "quantity_sold": 50 },
      { "product_id": 2, "name": "Mechanical Keyboard", "sku": "SKU-KEYB-001", "quantity_sold": 40 }
    ]
  }
}
```

The report uses **one aggregate Eloquent query** — `order_items` joined to `orders` and `products`, `SUM(quantity)` grouped by product, `ORDER BY quantity_sold DESC LIMIT 5`. Non-`cancelled` orders only; `created_at` must fall within the range. Multiple order lines for the same product in the range are summed.

### Payment webhook

No Bearer token — authenticity is proved with an HMAC signature. Read the secret from config (set `PAYMENT_WEBHOOK_SECRET` in `.env`, exposed as `config('services.payment.webhook_secret')`).

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/webhooks/payment` | `X-Signature` HMAC | Mark an order as paid (idempotent) |

**Headers**

| Header | Value |
|--------|-------|
| `Content-Type` | `application/json` |
| `X-Signature` | `hash_hmac('sha256', <raw request body>, PAYMENT_WEBHOOK_SECRET)` |

The signature must be computed on the **raw HTTP body bytes** exactly as sent. A plain hex digest is accepted, or a prefixed form such as `sha256=<hex>`.

**Body**

```json
{
  "transaction_id": "txn_abc123",
  "order_id": 10
}
```

**Success `200`**

```json
{
  "data": {
    "duplicate": false,
    "transaction_id": "txn_abc123",
    "order": { "id": 10, "status": "paid", "paid_at": "2026-11-29T08:05:00+00:00", "...": "..." }
  }
}
```

On the **first** call for a `transaction_id`, the order moves from `pending` → `paid` and a row is inserted into `payments`. On a **repeat** call with the same `transaction_id`, the response has `"duplicate": true`, the order is not modified again, and only one `payments` row exists — idempotency is enforced by the unique index on `transaction_id` and checked with Eloquent only.

**Errors**

| Status | When |
|--------|------|
| 401 | Missing or invalid `X-Signature` |
| 422 | Invalid payload, unknown order, or order not payable (e.g. `cancelled`) |
| 500 | `PAYMENT_WEBHOOK_SECRET` not configured |

**Signing example (PHP)**

```php
$body = json_encode(['transaction_id' => 'txn_abc123', 'order_id' => 10]);
$signature = hash_hmac('sha256', $body, env('PAYMENT_WEBHOOK_SECRET'));
// POST with header: X-Signature: {$signature}
```

#### How stock and concurrency are handled

`OrderService::placeOrder()` runs everything inside one `DB::transaction()`:

1. Locks all requested product rows with `SELECT ... FOR UPDATE`, **sorted by id** so two orders sharing products always lock in the same order and cannot deadlock.
2. Checks each product is active and has enough stock. Any failure throws a `422` and the whole transaction rolls back — nothing is partially ordered.
3. Creates the order and line items and decrements stock.

If two customers try to buy the last unit at the same time, the second transaction blocks on the row lock until the first commits, then sees `stock_quantity = 0` and gets a `422`. The transaction is retried up to 3 times if MySQL reports a deadlock.

**Price snapshot:** each line stores `product_name`, `product_sku`, `unit_price` and `line_total` at order time, and the order stores its `total`. Later product edits do not change existing orders. Money is calculated in integer cents to avoid floating-point rounding errors.

## Error format

Every API error uses the same JSON shape with the appropriate HTTP status code:

```json
{
  "message": "The email has already been taken.",
  "errors": {
    "email": ["The email has already been taken."]
  }
}
```

| Status | When |
|--------|------|
| 401 | Missing/invalid token, wrong login credentials, invalid payment webhook signature |
| 403 | Authenticated but not allowed (wrong role / not the owner) |
| 404 | Resource or route not found |
| 422 | Validation failed (`errors` key included) |
| 500 | Unexpected server error |

## Project structure

```
app/
├── Enums/
│   ├── UserRole.php                       # admin | customer
│   ├── ProductStatus.php                  # active | inactive
│   └── OrderStatus.php                    # pending | paid | cancelled | shipped
├── Exceptions/Handler.php                 # consistent JSON error rendering
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php
│   │   ├── ProductController.php
│   │   ├── OrderController.php
│   │   ├── PaymentWebhookController.php
│   │   └── AdminReportController.php
│   ├── Middleware/
│   │   ├── EnsureUserHasRole.php          # `role:admin` route middleware
│   │   └── VerifyPaymentWebhookSignature.php
│   ├── Requests/
│   │   ├── Auth/                          # RegisterRequest, LoginRequest
│   │   ├── Product/                       # List/Store/UpdateProductRequest
│   │   ├── Order/                         # ListOrdersRequest, PlaceOrderRequest
│   │   ├── Webhook/                       # PaymentWebhookRequest
│   │   └── Report/                        # TopProductsReportRequest
│   └── Resources/                         # User, Product, Order, OrderItem, PaymentWebhook
├── Jobs/SendOrderConfirmationEmail.php    # queued, 3 tries, backoff
├── Mail/OrderConfirmationMail.php         # Markdown mailable (resources/views/emails/orders)
├── Models/                                # User, Product, Order, OrderItem, Payment, QueueJob
├── Policies/
│   ├── ProductPolicy.php                  # admin writes, customers read active only
│   └── OrderPolicy.php                    # customers place & view own orders, admin views all
├── Console/Commands/CancelStalePendingOrders.php
└── Services/                              # Auth, Product, Order, PaymentWebhook, Report, StaleOrderCancellation
```

## Database

| Table | Notes |
|-------|-------|
| `users` | `role` column (indexed, default `customer`) |
| `products` | `sku` unique, `price` decimal(10,2), `stock_quantity` unsigned int, `status`, soft deletes; indexes on `name` and `(status, deleted_at)` |
| `jobs` / `failed_jobs` | Laravel database queue tables (pending and permanently failed queue jobs) |
| `orders` | FK `user_id` (restrict delete), `status`, `total` decimal(12,2), `paid_at`, `cancelled_at`; indexes on `(user_id, created_at)` and `(status, created_at)` |
| `order_items` | FK `order_id` (cascade), FK `product_id` (restrict); snapshot `product_name`, `product_sku`, `unit_price`, `quantity`, `line_total`; unique `(order_id, product_id)`, index `(product_id, quantity)` |
| `payments` | FK `order_id` (restrict), **`transaction_id` unique** — idempotency key for webhooks |
