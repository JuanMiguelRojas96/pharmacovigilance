# Pharmacovigilance Alert System

A module for a compounding pharmacy to find the customers who bought a medication from a specific lot (e.g. **951357**) within a date range, and notify them by email (and SMS).

- **Backend:** Laravel 13 REST API (PHP 8.6), Sanctum session authentication, MySQL 8.4
- **Frontend:** Vue 3 + TypeScript SPA (Vite, Vue Router, Pinia, Tailwind CSS 4)
- **Infrastructure:** Docker Compose (PHP-FPM, Nginx, MySQL, queue worker, Mailpit, Node)

## Repository structure

```
.
├── backend/                    Laravel API (API-only, versioned under /api/v1)
│   ├── app/
│   │   ├── Enums/{Module}/
│   │   ├── Models/{Module}/
│   │   ├── Http/Controllers/Api/V1/
│   │   └── Services/
│   ├── database/{migrations,factories,seeders}/{Module}/
│   └── tests/Feature/          PHPUnit tests, mirroring the same modules
├── frontend/                   Vue 3 SPA
├── docker/                     PHP image, Nginx and MySQL init scripts
├── docs/
│   ├── CONVENTIONS.md          Naming, style and architecture conventions
│   └── database/               ER model (draw.io)
├── docker-compose.yml
└── Makefile
```

Every backend layer is organised **by domain module** (`User`, `Customer`, `Medication`, `Order`, `Alert`, `AuditLog`), e.g. `app/Models/Alert/AlertStatus.php`. See [`docs/CONVENTIONS.md`](docs/CONVENTIONS.md).

## Getting started

There are two ways to run the project. Both use the same ports.

### Option A: everything in Docker

Requirements: Docker with Docker Compose.

```bash
git clone https://github.com/JuanMiguelRojas96/pharmacovigilance.git
cd pharmacovigilance
docker compose up -d --build     # or: make up
```

On first start the `app` container creates `backend/.env` from `.env.example`, installs Composer dependencies, generates the app key and runs the migrations. The `frontend` container installs the pnpm dependencies and starts Vite. This takes a minute or two; follow it with `docker compose logs -f`.

Open **http://localhost:5173**.

### Option B: hybrid (fast local development)

Only MySQL and Mailpit run in Docker; PHP and Node run on the host.

Requirements: PHP 8.3+ (with `pdo_mysql`, `intl`, `bcmath`), Composer, Node 22.18+/24.12+, pnpm 10, Docker.

```bash
make services       # MySQL + Mailpit in Docker
make setup          # .env, composer install, key, migrations, pnpm install

# each in its own terminal
make dev-backend    # Laravel on :8000
make dev-queue      # queue worker (sends the alerts)
make dev-frontend   # Vite on :5173
```

### Services and ports

| Service | URL / port | Notes |
|---|---|---|
| SPA | http://localhost:5173 | Vite proxies `/api` and `/sanctum` to the backend |
| API | http://localhost:8000/api/v1 | `GET /api/v1/health` checks API + database |
| Mailpit | http://localhost:8025 | Inbox where every email sent by the app lands |
| MySQL | `localhost:3307` | Port 3307 to avoid clashing with a local MySQL |

### Connecting with a database client (DBeaver, TablePlus…)

| Field | Value |
|---|---|
| Host | `localhost` |
| Port | `3307` |
| Database | `pharmacovigilance` |
| Username | `pharma` |
| Password | `secret` |

With MySQL 8 in DBeaver, set the driver properties `allowPublicKeyRetrieval=true` and `useSSL=false`.

### Demo data

The database is seeded automatically (Docker) or with `make setup` / `make fresh` (hybrid). The seed is reproducible and its dates are relative to today, so the default "last 30 days" search always has results:

- 8 medications; **Semaglutide 2.5 mg/mL, lot `951357`** is the recalled one
- 40 customers and 150 orders from the last 90 days
- 22 orders with lot 951357 inside the last 30 days, and 8 older ones (visible only when widening the date range)
- 8 alerts already sent by the pharmacist (6 emails, 1 failed email, 1 SMS), to show the "already notified" state

`make fresh` rebuilds the dev database from scratch with this data.

## Users and roles

All demo users share the password **`password`**.

| Username | Role | Who it represents |
|---|---|---|
| `admin` | Administrator | Pharmacy manager / quality lead who supervises the recall |
| `pharmacist` | Pharmacist | Operator who runs the recall: finds the lot and alerts customers |
| `viewer` | Viewer | Customer service or auditor: read-only consultation |

| Capability | admin | pharmacist | viewer |
|---|:-:|:-:|:-:|
| Log in | ✅ | ✅ | ✅ |
| Search by lot and date range, list orders | ✅ | ✅ | ✅ |
| View order details | ✅ | ✅ | ✅ |
| View customer details (email, phone) | ✅ | ✅ | ✅ |
| See whether a customer was already notified | ✅ | ✅ | ✅ |
| Send an alert to one customer | ✅ | ✅ | ❌ |
| Send bulk alerts | ✅ | ✅ | ❌ |
| Export results to CSV | ✅ | ✅ | ❌ |
| View the audit log | ✅ | ❌ | ❌ |

Why: sending an alert has real-world impact (a health warning reaches a patient), and a CSV export takes personal data of many customers out of the system, so both are limited to the people running the recall. The audit log is supervision information, so only administrators see it.

Permissions are enforced **in the API** (requests without the right role get `403 Forbidden`); the SPA only hides the actions a role cannot use. User management is out of scope: users come from the seeder.

## Running the tests

```bash
make test           # backend (PHPUnit) + frontend (Vitest)
make lint           # code style check (Pint + ESLint/oxlint)
make format         # auto-fix code style
```

Or separately: `cd backend && php artisan test` / `cd frontend && pnpm test:unit`. Every backend test carries a `#[TestDox]` sentence, so `php artisan test --testdox` prints a readable specification of the system.

Backend tests run against a dedicated MySQL database, **`pharmacovigilance_testing`**, so they never touch the development data and they exercise the same engine as production (composite foreign keys, collation). It is created automatically the first time the MySQL volume starts (`docker/mysql/init/`). If your volume predates it, recreate it with `docker compose down -v && make services`.

## Design decisions

### Database model

The full ER diagram lives in [`docs/database/er-diagram.drawio`](docs/database/er-diagram.drawio) (open it with [draw.io](https://app.diagrams.net)). The spec's minimum entities and column names are kept; additions are justified below.

- **`order_items` resolves the many-to-many** between `orders` and `medications`. It stores `quantity` and a copy of `unit_price` so historical orders do not change when prices do.
- **No `ENUM` columns.** Roles, alert channels and alert statuses are catalog tables (`roles`, `alert_channels`, `alert_statuses`) referenced by foreign keys. New values are inserted rows, not schema changes, and code looks them up by their unique `code`.
- **`alerts` and `audit_logs` are separate.** `alerts` is the business record of each recall notification (channel, status, sent time, message snapshot) and drives the "already notified" indicator; it allows re-sending. `audit_logs` is an append-only trail of user actions (logins, searches, exports, alerts sent, customer views), as asked in the audit requirement.
- **Integrity enforced by the database.** A composite foreign key `alerts(order_id, customer_id) → orders(id, customer_id)` prevents an alert from pointing to an order of a different customer. Clinical and audit records use `ON DELETE RESTRICT`; users are deactivated (`is_active`) instead of deleted.
- **Catalog rows are inserted by their migrations**, not by seeders: the app cannot work without them (a user needs a role), so they exist in every environment, including tests and production.
- **PHP backed enums name the catalog codes** (`RoleCode`, `AlertChannelCode`, `AlertStatusCode`) so code never relies on magic strings; the tables remain the source of truth and a test keeps both in sync.
- **Polymorphic audit targets use a morph map** (`customer`, `order`, `alert`…) instead of class names, so renaming a class never breaks historical audit rows.
- **Indexes follow the main queries:** lot lookup (`medications.lot_number` unique), lot → orders (`order_items(medication_id, order_id)`), date range (`orders.purchase_date`) and the "already notified" check on `alerts`.

### API

- **Versioned under `/api/v1`.** The spec lists example endpoints such as `/api/login`; here they live under `/api/v1/...` so the contract can evolve without breaking clients.
- **API-only Laravel.** No Blade views, web routes or frontend assets in the backend; the SPA lives in `frontend/`.

### Authentication

Sanctum **SPA (cookie/session) authentication** instead of API tokens: the session cookie is `HttpOnly`, so no token is ever stored in the browser. In development the Vite proxy serves the SPA and the API from the same origin.

### Infrastructure

- **One Compose file, two workflows:** `docker compose up` runs the whole stack for evaluators; `docker compose up mysql mailpit` gives the infrastructure for hybrid local development.
- **Database queue driver:** alert emails/SMS are queued in MySQL (`jobs` table), so bulk alerts do not block the request and no extra service (Redis) is needed at this scale.
- **Mailpit** captures outgoing email locally, so no real SMTP server is needed.

## Git workflow

Git Flow: `main` holds releases, `develop` is the integration branch, and each piece of work goes in a `feature/*` branch from `develop`, merged back through a pull request.
