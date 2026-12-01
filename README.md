# Pharmacovigilance Alert System

A module for a compounding pharmacy to find the customers who bought a medication from a specific lot (e.g. **951357**) within a date range, and notify them by email (and SMS).

| Part | Stack | Documentation |
|---|---|---|
| **Backend** | Laravel 13 REST API (PHP 8.6), Sanctum session authentication, MySQL 8.4 | [`backend/README.md`](backend/README.md): architecture, database, API, authentication, tests |
| **Frontend** | Vue 3 + TypeScript SPA (Vite, Vue Router, Pinia, Tailwind CSS 4) | [`frontend/README.md`](frontend/README.md): structure, commands, how it talks to the API |
| **Infrastructure** | Docker Compose (PHP-FPM, Nginx, MySQL, queue worker, Mailpit, Node) | This file |

## Contents

- [Repository structure](#repository-structure)
- [Getting started](#getting-started)
  - [Option A: everything in Docker](#option-a-everything-in-docker)
  - [Option B: hybrid (fast local development)](#option-b-hybrid-fast-local-development)
  - [Services and ports](#services-and-ports)
  - [Connecting with a database client](#connecting-with-a-database-client-dbeaver-tableplus)
- [Users and roles](#users-and-roles)
- [Quality checks](#quality-checks)
- [Infrastructure decisions](#infrastructure-decisions)
- [Git workflow](#git-workflow)
- Further reading: [backend](backend/README.md) · [frontend](frontend/README.md) · [coding conventions](docs/CONVENTIONS.md) · [ER diagram](docs/database/er-diagram.drawio)

## Repository structure

```
.
├── backend/              Laravel API          → backend/README.md
├── frontend/             Vue 3 SPA            → frontend/README.md
├── docker/               PHP image, Nginx and MySQL init scripts
├── docs/
│   ├── CONVENTIONS.md    Naming, style and architecture conventions (both apps)
│   └── database/         ER model (draw.io)
├── docker-compose.yml
└── Makefile              Shortcuts for both run modes, tests and linting
```

## Getting started

There are two ways to run the project. Both use the same ports.

### Option A: everything in Docker

Requirements: Docker with Docker Compose.

```bash
git clone https://github.com/JuanMiguelRojas96/pharmacovigilance.git
cd pharmacovigilance
docker compose up -d --build     # or: make up
```

On first start the `app` container creates `backend/.env` from `.env.example`, installs Composer dependencies, generates the app key, runs the migrations and seeds the demo data. The `frontend` container installs the pnpm dependencies and starts Vite. This takes a minute or two; follow it with `docker compose logs -f`.

Open **http://localhost:5173**.

### Option B: hybrid (fast local development)

Only MySQL and Mailpit run in Docker; PHP and Node run on the host.

Requirements: PHP 8.3+ (with `pdo_mysql`, `intl`, `bcmath`, `mbstring`), Composer, Node 22.18+/24.12+, pnpm 10, Docker.

```bash
make services       # MySQL + Mailpit in Docker
make setup          # .env, composer install, key, migrations + demo data, pnpm install

# each in its own terminal
make dev-backend    # Laravel on :8000
make dev-queue      # queue worker (sends the alerts)
make dev-frontend   # Vite on :5173
```

`make fresh` rebuilds the development database from scratch with the demo data (see [backend demo data](backend/README.md#demo-data)).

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

The API enforces these rules (`403 Forbidden` otherwise) and tells the SPA which actions to show; see [backend authentication](backend/README.md#authentication-api). User management is out of scope: users come from the seeder.

## Quality checks

```bash
make test           # backend (PHPUnit) + frontend (Vitest)
make lint           # code style check (Pint + ESLint/oxlint)
make format         # auto-fix code style
```

Details per app: [backend tests](backend/README.md#tests) · [frontend tests](frontend/README.md#tests).

## Infrastructure decisions

- **One Compose file, two workflows:** `docker compose up` runs the whole stack for evaluators; `docker compose up mysql mailpit` gives the infrastructure for hybrid local development.
- **The backend container prepares itself** (dependencies, key, migrations, idempotent seed) and only then reports healthy, so the queue worker and Nginx start after it.
- **Database queue driver:** alert emails/SMS are queued in MySQL (`jobs` table), so bulk alerts do not block the request and no extra service (Redis) is needed at this scale.
- **Mailpit** captures outgoing email locally, so no real SMTP server is needed.
- **Dedicated test database** (`pharmacovigilance_testing`) created by a MySQL init script, so tests never touch development data.

## Git workflow

Git Flow: `main` holds releases, `develop` is the integration branch, and each piece of work goes in a `feature/*` branch from `develop`, merged back through a pull request. Commits follow [Conventional Commits](https://www.conventionalcommits.org/).
