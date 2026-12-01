# Backend: Pharmacovigilance API

Laravel 13 REST API (PHP 8.6) with Sanctum session authentication and MySQL 8.4. API-only: no Blade views or frontend assets; the SPA lives in [`../frontend`](../frontend/README.md).

← Back to the [project README](../README.md) (setup, services, demo users).

## Contents

- [Structure](#structure)
- [Commands](#commands)
- [Architecture](#architecture)
- [Database](#database)
- [Authentication API](#authentication-api)
- [Tests](#tests)

## Structure

Every layer is organised **by domain module** (`User`, `Customer`, `Medication`, `Order`, `Alert`, `AuditLog`); namespaces mirror the folders, e.g. `app/Models/Alert/AlertStatus.php` → `App\Models\Alert\AlertStatus`.

```
backend/
├── app/
│   ├── Dto/{Module}/            Immutable data passed to services
│   ├── Enums/{Module}/          Catalog codes and fixed value sets
│   ├── Exceptions/{Module}/     Domain exceptions that render their own response
│   ├── Http/
│   │   ├── Controllers/Api/V1/{Module}/
│   │   ├── Middleware/{Module}/
│   │   ├── RateLimiters/{Module}/
│   │   ├── Requests/{Module}/   Input validation (+ conversion to a DTO)
│   │   ├── Resources/{Module}/  JSON output
│   │   └── Session/
│   ├── Models/{Module}/
│   ├── Policies/{Module}/       Role-based authorization rules
│   ├── Providers/{Layer}/       One service provider per responsibility
│   └── Services/{Module}/       Business logic
├── database/
│   ├── migrations/{Module}/     (Framework/ for Laravel's own tables)
│   ├── factories/{Module}/
│   └── seeders/{Module}/
├── routes/
│   ├── api.php                  Index: mounts one file per module
│   └── api/v1/{module}.php
└── tests/
    ├── Feature/                 Endpoints, models, schema rules, services, policies
    └── Unit/                    Pure logic, no database
```

Naming, style and folder rules: [`docs/CONVENTIONS.md`](../docs/CONVENTIONS.md).

## Commands

Run from `backend/` (with the hybrid setup) or prefix with `docker compose exec app` (full Docker).

```bash
php artisan serve --port=8000      # API on http://localhost:8000
php artisan queue:work             # process queued jobs (alerts)
php artisan migrate:fresh --seed   # rebuild the database with demo data
php artisan test                   # PHPUnit
php artisan test --testdox         # tests printed as a readable specification
vendor/bin/pint                    # fix code style (vendor/bin/pint --test only checks)
```

## Architecture

### Request flow

```
route (routes/api/v1/{module}.php)
  → middleware chain   (session/CSRF, auth:sanctum, active, throttle)
  → FormRequest        validates the input shape and builds a DTO
  → Controller         thin: delegates, handles HTTP concerns (session, status codes)
  → Service            business rules; depends on contracts (interfaces), not implementations
  → Resource           shapes the JSON response
errors → domain exceptions with render() turn themselves into the right response
```

### Decisions

- **Versioned under `/api/v1`.** The spec lists example endpoints such as `/api/login`; here they live under `/api/v1/...` so the contract can evolve without breaking clients.
- **One route file per module** (`routes/api/v1/auth.php`…); `routes/api.php` only mounts them, so it reads as an index of the API.
- **One service provider per responsibility** (`Providers/Database/ModuleMigrationServiceProvider`, `Providers/Http/RateLimitServiceProvider`…), listed in `bootstrap/providers.php`. Providers only wire things in; the rules they register live in their own classes.
- **Contracts where there are several consumers.** `AuditLoggerInterface` (used by authentication, and later by alerts and exports) is bound to `AuditLogService` in a provider, so callers never depend on how the audit trail is stored.
- **DTOs** (`final readonly` classes in `app/Dto/`) carry structured data into services instead of loose parameters.

## Database

The full ER diagram lives in [`docs/database/er-diagram.drawio`](../docs/database/er-diagram.drawio) (open it with [draw.io](https://app.diagrams.net)). The spec's minimum entities and column names are kept; additions are justified below.

- **`order_items` resolves the many-to-many** between `orders` and `medications`. It stores `quantity` and a copy of `unit_price` so historical orders do not change when prices do.
- **No `ENUM` columns.** Roles, alert channels and alert statuses are catalog tables (`roles`, `alert_channels`, `alert_statuses`) referenced by foreign keys. New values are inserted rows, not schema changes, and code looks them up by their unique `code`.
- **Catalog rows are inserted by their migrations**, not by seeders: the app cannot work without them (a user needs a role), so they exist in every environment, including tests and production.
- **PHP backed enums name the catalog codes** (`RoleCode`, `AlertChannelCode`, `AlertStatusCode`) so code never relies on magic strings; the tables remain the source of truth and a test keeps both in sync.
- **`alerts` and `audit_logs` are separate.** `alerts` is the business record of each recall notification (channel, status, sent time, message snapshot) and drives the "already notified" indicator; it allows re-sending. `audit_logs` is an append-only trail of user actions (logins, searches, exports, alerts sent, customer views), as asked in the audit requirement.
- **Integrity enforced by the database.** A composite foreign key `alerts(order_id, customer_id) → orders(id, customer_id)` prevents an alert from pointing to an order of a different customer. Clinical and audit records use `ON DELETE RESTRICT`; users are deactivated (`is_active`) instead of deleted.
- **Polymorphic audit targets use a morph map** (`customer`, `order`, `alert`…) instead of class names, so renaming a class never breaks historical audit rows.
- **Indexes follow the main queries:** lot lookup (`medications.lot_number` unique), lot → orders (`order_items(medication_id, order_id)`), date range (`orders.purchase_date`) and the "already notified" check on `alerts`.
- **Models document their columns** with `@property` annotations typed as their casts return them, since Eloquent reads columns through `__get()`.

### Demo data

`DatabaseSeeder` only orchestrates one seeder per entity, in foreign key order; each one reads from the database what it needs. It is idempotent (skips a seeded database) and uses a fixed Faker seed with dates relative to today, so the default "last 30 days" search always has results:

- 8 medications; **Semaglutide 2.5 mg/mL, lot `951357`** is the recalled one
- 40 customers and 150 orders from the last 90 days
- 22 orders with lot 951357 inside the last 30 days, and 8 older ones (visible only when widening the date range)
- 8 alerts already sent by the pharmacist (6 emails, 1 failed email, 1 SMS), to show the "already notified" state

## Authentication API

Sanctum **SPA (cookie/session) authentication**. All endpoints live under `/api/v1/auth`.

| Method | Endpoint | Auth | Success | Purpose |
|---|---|---|---|---|
| `GET` | `/sanctum/csrf-cookie` | — | `204` | Sets the `XSRF-TOKEN` cookie; call it once before logging in |
| `POST` | `/api/v1/auth/login` | — | `200` + user | Body `{ "username", "password" }`; starts the session |
| `GET` | `/api/v1/auth/me` | session | `200` + user | The current user; the SPA calls it on load to restore the session |
| `POST` | `/api/v1/auth/logout` | session | `204` | Ends the session |

The user returned by login and `/me`:

```json
{
  "data": {
    "id": 2,
    "username": "pharmacist",
    "name": "Pharmacist User",
    "email": "pharmacist@pharmacy.test",
    "role": { "code": "pharmacist", "name": "Pharmacist" },
    "permissions": { "send_alerts": true, "export_orders": true, "view_audit_log": false }
  }
}
```

| Status | When | Body |
|---|---|---|
| `422` | Missing or invalid fields, wrong username or password (one generic message), or a disabled account | `{ "message", "errors": { "username": [...] } }` |
| `401` | No session, or the account was disabled while logged in (the session is ended) | `{ "message" }` |
| `419` | Missing or wrong CSRF token | `{ "message" }` |
| `429` | More than 5 login attempts in a minute for the same username and IP | `{ "message" }` |

Requests only get a session when they come from the SPA's origin (`SANCTUM_STATEFUL_DOMAINS`, `localhost:5173` by default), identified by the `Origin` or `Referer` header, and state-changing requests must send the `X-XSRF-TOKEN` header. The SPA does both automatically. To try it from a terminal:

```bash
API=http://localhost:8000; SPA=http://localhost:5173; JAR=$(mktemp)
xsrf() { python3 -c "import sys,urllib.parse;[print(urllib.parse.unquote(l.split('\t')[6].strip())) for l in open(sys.argv[1]) if '\tXSRF-TOKEN\t' in l]" "$JAR"; }

curl -s -c "$JAR" -b "$JAR" -H "Referer: $SPA" "$API/sanctum/csrf-cookie"
curl -s -c "$JAR" -b "$JAR" -H "Referer: $SPA" -H "Accept: application/json" -H "X-XSRF-TOKEN: $(xsrf)" \
     -X POST "$API/api/v1/auth/login" -d username=pharmacist -d password=password
curl -s -c "$JAR" -b "$JAR" -H "Referer: $SPA" -H "Accept: application/json" "$API/api/v1/auth/me"
```

### Security decisions

- **Session cookie instead of API tokens:** the cookie is `HttpOnly`, so no token is ever stored in the browser, and CSRF is enforced with the `XSRF-TOKEN` cookie.
- **No username enumeration.** An unknown username and a wrong password get the same message, and an unknown username still pays one password hash, so response time does not reveal which usernames exist.
- **Brute-force protection:** 5 login attempts per minute, keyed by username and IP (per IP only would lock out colleagues behind the same network).
- **Session hardening:** the session id is regenerated on login (against session fixation), and logout destroys the session data and the CSRF token. Sessions expire after 30 minutes of inactivity.
- **Disabled accounts** cannot log in, and a user disabled while logged in is logged out on their next request (`EnsureUserIsActive` middleware).
- **Audited:** logins and logouts go to `audit_logs`, with the logout reason (`user_requested` or `account_disabled`). Rejected login attempts go to the application log with the username and IP, never the password.
- **Authorization lives in policies** (`AlertPolicy`, `OrderPolicy`, `AuditLogPolicy`), discovered automatically from the model namespace (`Models` → `Policies`); the same policies produce the `permissions` returned to the SPA, and requests without the right role get `403 Forbidden`.

## Tests

- Tests run against a dedicated MySQL database, **`pharmacovigilance_testing`**, so they never touch the development data and they exercise the same engine as production (composite foreign keys, collation). It is created automatically the first time the MySQL volume starts (`docker/mysql/init/`). If your volume predates it, recreate it with `docker compose down -v && make services`.
- Every test is marked with `#[Test]` and carries a `#[TestDox]` sentence, so `php artisan test --testdox` prints a readable specification of the system.
- Database rules are tested per model (`tests/Feature/Database/Schema/{Module}/{Model}SchemaTest.php`), policies per role with data providers, and endpoints through the full middleware chain.
