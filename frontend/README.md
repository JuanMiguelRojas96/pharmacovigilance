# Frontend: Pharmacovigilance SPA

Vue 3 + TypeScript single-page application that consumes the [backend API](../backend/README.md).

← Back to the [project README](../README.md) (setup, services, demo users).

## Contents

- [Stack](#stack)
- [Structure](#structure)
- [Commands](#commands)
- [Talking to the API](#talking-to-the-api)
- [Tests](#tests)

## Stack

| Tool | Purpose |
|---|---|
| Vue 3 (Composition API, `<script setup>`) + TypeScript | UI and type safety |
| Vite 8 | Dev server, proxy to the API and production build |
| Vue Router | Client-side routes |
| Pinia | Shared state (e.g. the authenticated user) |
| Tailwind CSS 4 | Styling |
| axios | HTTP client |
| Vitest + Vue Test Utils | Unit tests |
| ESLint + oxlint + Prettier | Linting and formatting |
| pnpm 10 | Package manager (`pnpm-lock.yaml` is committed) |

## Structure

```
frontend/src/
├── main.ts          App bootstrap (Pinia, router, global CSS)
├── App.vue          Root component (renders the current route)
├── router/          Route definitions (views are lazy-loaded)
├── views/           One component per route, named *View.vue
│   └── __tests__/   Tests next to what they test (*.spec.ts)
├── components/      Reusable components (grouped by module as features grow)
├── stores/          Pinia stores (use{Name}Store)
└── assets/          Global CSS (Tailwind entry point)
```

Naming and folder rules: [`docs/CONVENTIONS.md`](../docs/CONVENTIONS.md#typescript-and-vue-frontend).

## Commands

Run from `frontend/` (with the hybrid setup); in full Docker the `frontend` container runs `pnpm dev` for you.

```bash
pnpm install          # dependencies, exactly as pinned in pnpm-lock.yaml
pnpm dev              # dev server on http://localhost:5173
pnpm type-check       # vue-tsc
pnpm test:unit        # Vitest (watch mode; add --run for a single run)
pnpm lint             # oxlint + ESLint (with --fix)
pnpm format           # Prettier
pnpm build            # type-check + production build into dist/
```

## Talking to the API

- **Same origin through the Vite proxy.** The SPA calls relative URLs (`/api/v1/...`, `/sanctum/...`) and Vite forwards them to the backend (`vite.config.ts`). The browser only ever sees `localhost:5173`, so Sanctum's session cookies work without CORS configuration.
- **Proxy target:** `API_PROXY_TARGET` environment variable, `http://localhost:8000` by default (hybrid). In Docker it is `http://nginx`.
- **Authentication flow:** request `/sanctum/csrf-cookie` once, then `POST /api/v1/auth/login`; from then on the session cookie travels automatically. axios reads the `XSRF-TOKEN` cookie and sends it back as the `X-XSRF-TOKEN` header on same-origin requests, which the API requires for state-changing calls. Endpoints, payloads and errors: [backend Authentication API](../backend/README.md#authentication-api).
- **Permissions:** login and `/me` return the user's `permissions` (`send_alerts`, `export_orders`, `view_audit_log`). The SPA uses them only to hide actions a role cannot perform; the API enforces them anyway (`403`).

## Tests

- Files are named `*.spec.ts` and live in a `__tests__/` folder next to the code they test.
- `describe('{Subject}')` per unit and `it('should …')` per behavior; external dependencies (such as axios) are mocked.
