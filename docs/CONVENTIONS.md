# Coding conventions

Naming and style rules for this repository. They follow the community standards for each stack, so the code reads the way any PHP, Laravel, Vue or TypeScript developer expects. Style rules are enforced by tools (`make lint`); naming rules are enforced in code review.

All identifiers, comments, commit messages and documentation are in **English**.

## Architecture: one folder per domain module

Inside every layer, code is grouped **by domain module** rather than kept flat, so everything about one part of the business lives together.

| Module | Models | Enums |
|---|---|---|
| `User` | `User`, `Role` | `RoleCode` |
| `Customer` | `Customer` | |
| `Medication` | `Medication` | |
| `Order` | `Order`, `OrderItem` | |
| `Alert` | `Alert`, `AlertChannel`, `AlertStatus` | `AlertChannelCode`, `AlertStatusCode` |
| `AuditLog` | `AuditLog` | |

A class belongs to the module of the entity it is about (`OrderItem` and `Order` are one module because an item never exists without its order). A new entity either joins an existing module or creates a new one.

The same `{Module}` folder is used in every layer, and namespaces mirror the folders (PSR-4):

```
backend/
├── app/
│   ├── Dto/{Module}/                       App\Dto\AuditLog\AuditEntryDto
│   ├── Enums/{Module}/                     App\Enums\Alert\AlertStatusCode
│   ├── Models/{Module}/                    App\Models\Alert\Alert
│   ├── Http/Controllers/Api/V1/{Module}/   App\Http\Controllers\Api\V1\Order\OrderController
│   ├── Http/Requests/{Module}/
│   ├── Http/Resources/{Module}/
│   ├── Policies/{Module}/
│   └── Services/{Module}/
├── database/
│   ├── factories/{Module}/                 Database\Factories\Alert\AlertFactory
│   ├── migrations/{Module}/                (Framework/ for Laravel's own tables)
│   └── seeders/{Module}/                   Database\Seeders\Alert\AlertSeeder
└── tests/Feature/
    ├── Api/V1/{Module}/                    endpoint tests
    ├── Models/{Module}/                    model behavior tests
    ├── Database/Schema/{Module}/           one {Model}SchemaTest per model (database rules)
    └── Database/Seeders/
```

Rules:

- **Cross-cutting classes stay at the root of their layer**, outside any module: `DatabaseSeeder` (orchestrates every module), `HealthController` (not about a domain entity), base classes such as `Controller` and `TestCase`.
- **Migrations:** Laravel only scans `database/migrations/` itself, so `AppServiceProvider` registers each module folder. Files still run in global timestamp order, which keeps foreign keys valid. Create new ones with `php artisan make:migration create_x_table --path=database/migrations/{Module}`.
- **Service providers:** one provider per responsibility, grouped by layer in `app/Providers/{Layer}/` (e.g. `Database/MorphMapServiceProvider`, `Http/RateLimitServiceProvider`) and listed in order in `bootstrap/providers.php`. There is no catch-all `AppServiceProvider`. A provider only wires things into the framework; the rules it registers live in their own classes (e.g. one class per rate limiter in `app/Http/RateLimiters/{Module}/`) so adding a rule never means editing the provider's logic.
- **Policies** are discovered automatically by Laravel from the model namespace (`App\Models\Order\Order` → `App\Policies\Order\OrderPolicy`), so they need no registration; each policy has a test asserting `Gate::getPolicyFor()` finds it, because a misnamed policy is silently ignored.
- **Factories** are resolved automatically from the model namespace (`App\Models\Order\Order` → `Database\Factories\Order\OrderFactory`); keep both in the same module folder.
- **Frontend** follows the same idea once features exist: `src/components/{module}/`, with shared UI primitives in `src/components/base/`.

## PHP (backend)

Based on [PSR-1](https://www.php-fig.org/psr/psr-1/) (basic coding standard), [PSR-4](https://www.php-fig.org/psr/psr-4/) (autoloading), [PER Coding Style](https://www.php-fig.org/per/coding-style/) (formatting) and the [PHP-FIG naming conventions](https://www.php-fig.org/bylaws/psr-naming-conventions/).

| Element | Convention | Example |
|---|---|---|
| Namespace | `PascalCase`, mirrors the folder (PSR-4) | `App\Http\Controllers\Api\V1` |
| Class | `PascalCase`, singular noun, one class per file named after it | `Medication`, `OrderItem` |
| Abstract class | `Abstract` prefix | `AbstractNotificationChannel` |
| Interface | `Interface` suffix | `SmsGatewayInterface` |
| Trait | `Trait` suffix | `RecordsAuditTrait` |
| Enum | `PascalCase`, singular | `RoleCode`, `AlertStatusCode` |
| Enum case | `PascalCase` | `RoleCode::Pharmacist` |
| Method / function | `camelCase`, starts with a verb | `hasRole()`, `idFor()`, `pickMedications()` |
| Boolean method | `is` / `has` / `can` / `should` prefix | `hasRole()`, `isActive()` |
| Property | `camelCase` | `$otherMedications` |
| Variable / parameter | `camelCase`, descriptive (no abbreviations) | `$recalledOrders`, `$minDaysAgo` |
| Class constant | `UPPER_SNAKE_CASE` | `RECALLED_LOT`, `REGULAR_ORDERS` |

Other rules:

- Typed parameters, return types and properties everywhere (`: void`, `: bool`, `?string`).
- Named arguments when a call has several scalars of the same type: `createOrders(22, includeRecalled: true, minDaysAgo: 0, maxDaysAgo: 29)`.
- No magic strings or numbers for domain values: use enums (`RoleCode::Admin`) or named constants.
- **Eloquent models document their columns and relations with PHPDoc** (`@property` for columns, `@property-read` for relations), typed as their casts return them (`bool`, `Carbon`, enums, `string` for `decimal`). Eloquent reads columns through the magic `__get()`, so without these the editor cannot check or autocomplete them. Every new column or relation is annotated in the same change.

### Laravel classes

| Type | Pattern | Example |
|---|---|---|
| Model | Singular noun | `Medication`, `AuditLog` |
| Controller | Singular resource + `Controller`, under `Api/V1` | `OrderController`, `HealthController` |
| Form request | Verb + resource + `Request` | `SearchOrdersRequest`, `SendAlertsRequest` |
| API resource | Model + `Resource` | `OrderResource` |
| Service | Domain + `Service` | `RecallAlertService`, `AuditLogService` |
| Service contract | Role + `Interface`, next to its service | `AuditLoggerInterface` |
| DTO (data transfer object) | Noun for what it carries + `Dto`, `final readonly`, in `app/Dto/{Module}/` | `AuditEntryDto` |
| Policy | Model + `Policy` | `AlertPolicy` |
| Job | Imperative verb phrase | `SendRecallAlert` |
| Notification | Noun + `Notification` | `RecallAlertNotification` |
| Factory / Seeder | Model + `Factory` / `Seeder` | `OrderFactory`, `OrderSeeder` |
| Migration file | `create_{table}_table`, `add_{column}_to_{table}_table` | `create_order_items_table` |
| Model relation | `camelCase`; singular for one (`belongsTo`), plural for many (`hasMany`) | `customer()`, `items()` |

## Database (MySQL)

| Element | Convention | Example |
|---|---|---|
| Table | `snake_case`, plural | `order_items`, `alert_statuses` |
| Column | `snake_case` | `purchase_date`, `lot_number` |
| Primary key | `id` | |
| Foreign key column | `{singular_table}_id` | `customer_id`, `alert_status_id` |
| Boolean column | `is_` / `has_` prefix | `is_active` |
| Timestamp column | `_at` suffix | `sent_at`, `created_at` |
| Date column | `_date` suffix | `purchase_date`, `expiration_date` |
| Catalog code | lowercase `snake_case` in a unique `code` column | `queued`, `pharmacist` |

No `ENUM` columns: fixed value sets live in catalog tables referenced by foreign keys.

## HTTP API

| Element | Convention | Example |
|---|---|---|
| Base path | Versioned | `/api/v1/...` |
| Resource path | `kebab-case`, plural nouns | `/api/v1/orders`, `/api/v1/audit-logs` |
| Query parameters and JSON keys | `snake_case` (same as the database) | `?lot=951357&start_date=2026-11-01`, `"purchase_date"` |
| Route name | dot notation | `v1.orders.index` |
| Route file | One file per module in `routes/api/{version}/{module}.php` (lowercase); `routes/api.php` is only the index that mounts each file under its prefix | `routes/api/v1/auth.php` → `/api/v1/auth/*` |

## TypeScript and Vue (frontend)

Based on the [Vue style guide](https://vuejs.org/style-guide/) and common TypeScript conventions.

| Element | Convention | Example |
|---|---|---|
| Component file and name | `PascalCase`, multi-word | `OrdersTable.vue`, `AlertConfirmModal.vue` |
| Base / reusable UI component | `Base` prefix | `BaseButton.vue`, `BaseModal.vue` |
| Route view | `View` suffix, in `src/views/` | `OrderSearchView.vue` |
| Composable | `use` prefix, `camelCase` file | `useOrderSearch.ts` |
| Pinia store | `use{Name}Store`, file named after the store | `useAuthStore` in `stores/auth.ts` |
| Other TS module | `camelCase` file | `apiClient.ts` |
| Type / interface | `PascalCase`, no `I` prefix | `Order`, `AlertRequest` |
| Variable / function | `camelCase` | `apiStatus`, `fetchOrders()` |
| Constant | `UPPER_SNAKE_CASE` for module-level constants | `DEFAULT_RANGE_DAYS` |
| Props | `camelCase` in script, `kebab-case` in templates | `lotNumber` / `lot-number` |
| Events | `camelCase` in `defineEmits`, `kebab-case` in templates | `alertSent` / `@alert-sent` |

## Tests

### PHPUnit (backend)

- One test class per unit under test, named `{Subject}Test`, inside the same `{Module}` folder as the code it tests (see the architecture section).
- Database rules (unique, foreign keys, cascade / restrict, catalog ↔ enum sync) are tested per model in `tests/Feature/Database/Schema/{Module}/{Model}SchemaTest.php`.
- Test methods are `camelCase`, start with `should`, and are marked with `#[Test]` (no `test_` prefix).
- Every test has a `#[TestDox('...')]` sentence describing the expected behavior; `php artisan test --testdox` prints them as a readable specification.
- Arrange / Act / Assert blocks separated by blank lines.

```php
#[Test]
#[TestDox('Rejects two medications with the same lot number')]
public function shouldRejectADuplicatedLotNumber(): void
{
    Medication::factory()->create(['lot_number' => '951357']);

    $this->expectException(QueryException::class);

    Medication::factory()->create(['lot_number' => '951357']);
}
```

### Vitest (frontend)

- Files named `{Subject}.spec.ts` in a `__tests__/` folder next to the subject.
- `describe('{Subject}')` per unit and `it('should …')` per behavior.

## Git

| Element | Convention | Example |
|---|---|---|
| Branch | Git Flow: `feature/`, `release/`, `hotfix/` + `kebab-case` | `feature/database`, `release/1.0.0` |
| Commit message | [Conventional Commits](https://www.conventionalcommits.org/) | `feat(database): add migrations…` |
