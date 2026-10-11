# Finjan — Application Architecture

> **Purpose:** Permanent reference for developers and AI agents working on this repository.  
> **Analysis date:** 2026-08-30  
> **Branch / commit observed:** `project-struacture` @ `a68d70e` (includes merged PR #13 / sales stack from `reports-page`)  
> **Note:** This document describes the architecture **as implemented in the repository at the time of analysis**, not an ideal target state. Where behavior is inconsistent or incomplete, that is called out explicitly.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Architectural Style](#2-architectural-style)
3. [Request Lifecycle](#3-request-lifecycle)
4. [Directory & Layer Map](#4-directory--layer-map)
5. [Design Patterns (Verified)](#5-design-patterns-verified)
6. [Sales / Payment / Reports Architecture](#6-sales--payment--reports-architecture)
7. [Database Architecture](#7-database-architecture)
8. [Security & Authorization](#8-security--authorization)
9. [Validation Architecture](#9-validation-architecture)
10. [Testing Architecture](#10-testing-architecture)
11. [Frontend / Blade Architecture](#11-frontend--blade-architecture)
12. [Localization Architecture](#12-localization-architecture)
13. [Project Conventions](#13-project-conventions)
14. [Technical Debt & Risks](#14-technical-debt--risks)
15. [Architecture Decision Summary](#15-architecture-decision-summary)
16. [Working on This Project](#16-working-on-this-project)

---

## 1. Project Overview

**Finjan** (branded “Fingan” in code) is a Laravel 13 coffee-shop application with:

- A **public marketing site** (home, menu, membership)
- **Member portal** (profile, points, dashboard)
- **Admin/staff back office** (products, members, checkout, refunds, reports, staff management)
- **Cash-only POS checkout** for staff
- **Sales reporting** with Excel export
- **Bilingual UI** (English + Arabic, RTL)

### Stack (verified)

| Layer | Technology |
|---|---|
| Backend | PHP 8.4, Laravel 13 |
| Database | MySQL (production); SQLite in-memory (tests) |
| Frontend | Blade, Bootstrap 5, jQuery, SCSS |
| Build | Vite 8 (`resources/scss/app.scss`, `resources/js/app.js`) |
| Excel | `phpoffice/phpspreadsheet` ^5.9 |
| QR codes | `simplesoftwareio/simple-qrcode` ^4.2 |
| Web Push | `minishlink/web-push` ^11.0 (VAPID; see [`web-push.md`](web-push.md)) |

### What the codebase does **not** use (verified absent)

- Repository classes
- Action / Command handler classes
- Domain events/listeners (except Laravel’s `Lockout` event in login)
- Queued jobs (`app/Jobs` does not exist; the scheduled worker is ready — see [`queue-and-scheduler.md`](queue-and-scheduler.md))
- Laravel Policies or `Gate::` authorization
- API routes / Sanctum (web-only)

---

## 2. Architectural Style

### Primary style: **Laravel MVC + selective Service Layer**

The application follows standard Laravel MVC for most features. **Business logic for sales, payments, refunds, loyalty, and reports lives in dedicated service classes** under `app/Sales/` and `app/Reports/`.

This is **not** Clean Architecture or Hexagonal Architecture. There are no ports/adapters, no domain layer isolated from Eloquent, and no repository abstractions.

### Layers and responsibilities

| Layer | Location | Responsibility |
|---|---|---|
| **Routes** | `routes/web.php` | URL → controller mapping, middleware groups |
| **Middleware** | `app/Http/Middleware/` | Auth role gates, locale |
| **Form Requests** | `app/Http/Requests/` | HTTP input validation; some `authorize()` checks |
| **Controllers** | `app/Http/Controllers/` | Thin orchestration: load data, call services, return views/redirects |
| **Services** | `app/Sales/`, `app/Reports/` | Sales/payment/refund/report business workflows |
| **Models** | `app/Models/` | Eloquent persistence, relationships, scopes, **some** invariants |
| **Enums** | `app/Enums/` | Status/method string constants with helper methods |
| **Views** | `resources/views/` | Blade templates; module-specific inline JS |
| **Config** | `config/` | App + `config/business.php` for currency/loyalty |
| **Database** | `database/migrations/` | Schema, indexes, one data backfill |

### Where things live

| Concern | Primary location |
|---|---|
| Business logic (sales) | `app/Sales/*`, `app/Reports/SalesReportService.php` |
| HTTP validation | Form Requests; **also** inline `$request->validate()` in some controllers |
| Authorization | Middleware (`admin`, `staff`, `member`), Form Request `authorize()`, route model binding, occasional controller checks |
| Database access | Eloquent models + query builder in `SalesReportService` |
| Presentation | Blade + SCSS + page-local `<script>` blocks |

### Pattern inconsistency (documented, not hidden)

Older/admin CRUD areas (`ProductController`, `MemberController`) validate inside the controller. Newer sales modules use Form Requests consistently.

---

## 3. Request Lifecycle

### Standard web request (sales module example)

```text
HTTP Request
  → routes/web.php
  → Middleware stack: web, SetLocale, auth, staff|admin
  → Form Request (validation + optional authorize)
  → Controller (thin)
  → Service (business workflow)
  → Model / DB::transaction
  → Database
  → Redirect or View / JSON response
```

### Concrete checkout flow

```text
POST /admin/checkout
  → middleware: auth, staff
  → CheckoutRequest (rules)
  → CheckoutController::store()
  → CheckoutService::checkout()
       → Order + OrderItem (Pending)
       → CashPaymentService::confirm()
            → Payment (Paid)
            → Order (Completed)
            → LoyaltyPointsService::awardForCompletedOrder()
  → redirect with flash receipt
```

### Concrete refund flow

```text
POST /admin/refunds/{order}
  → middleware: auth, staff
  → Route binding: {order} → completed sales only
  → RefundRequest (rules + authorize + after-validator business checks)
  → RefundController::store()
  → PaymentRefundService::refund()
       → Payment.refunded_amount updated
       → Order.refunded_amount synced from payments
       → Order status: Completed | Refunded
       → LoyaltyPointsService::reverseForRefundedOrder() on full refund
  → redirect with success flash
```

### Reports JSON flow

```text
GET /admin/reports/data
  → middleware: auth, staff, admin
  → SalesReportRequest
  → ReportsController::data()
  → SalesReportService::dashboard(ReportPeriod)
  → JSON response
```

---

## 4. Directory & Layer Map

```text
app/
├── Enums/              OrderStatus, PaymentStatus, PaymentMethod
├── Http/
│   ├── Controllers/
│   │   ├── Admin/      Dashboard, Checkout, Refund, Reports, Staff, Member, Product
│   │   ├── Auth/       AuthController
│   │   └── Member/     Dashboard, Profile
│   ├── Middleware/     IsAdmin, IsStaff, IsMember, SetLocale
│   └── Requests/
│       ├── Admin/      Checkout, Refund, SalesReport, StoreStaff, UpdateStaff
│       └── Auth/       Login, Register
├── Models/             User, Product, Category, Order, OrderItem, Payment, ...
├── Reports/            ReportPeriod, SalesReportService, SalesReportExport
├── Sales/              CheckoutService, CashPaymentService, PaymentRefundService,
│                       LoyaltyPointsService, SalesAmounts
└── Providers/          AppServiceProvider (route bindings)

database/
├── migrations/         Schema including orders, payments, loyalty order_id
├── factories/          User, Order, Payment
└── seeders/            DatabaseSeeder + SalesTestSeeder (dev-only)

resources/
├── scss/app.scss       Global styles (public + admin + sales modules)
├── js/app.js           Bootstrap, jQuery, shared admin UX
└── views/
    ├── layouts/        app, admin, member
    ├── admin/          checkout, refunds, reports, staff, members, products
    └── components/     field-error, validation-summary

tests/
├── AuditTestCase.php   Base for feature tests (RefreshDatabase, InteractsWithSales)
├── Concerns/           InteractsWithSales
├── Feature/Admin/      CashCheckout, Refund, SalesReports, Loyalty, Staff, Seeder
├── Feature/Audit/      Auth, IDOR, integrity
└── Unit/               SalesAmountsTest
```

---

## 5. Design Patterns (Verified)

Only patterns with clear evidence in code are listed.

### Service Layer

| | |
|---|---|
| **Where** | `app/Sales/*`, `app/Reports/SalesReportService.php` |
| **Why** | Encapsulate multi-step transactional workflows (checkout, payment, refund, reporting) outside controllers |
| **Example** | `CheckoutService::checkout()` creates order items then delegates to `CashPaymentService` |
| **Appropriate?** | Yes for this domain complexity |
| **Limitation** | Not used consistently outside sales; CRUD controllers still contain logic |

### Dependency Injection (constructor injection)

| | |
|---|---|
| **Where** | `CheckoutService` → `CashPaymentService`; `CashPaymentService` → `LoyaltyPointsService`; `SalesReportExport` → `SalesReportService`; controllers type-hint services in method signatures |
| **Why** | Laravel container resolves collaborators |
| **Example** | `CheckoutController::store(CheckoutRequest, CheckoutService $checkout)` |
| **Appropriate?** | Yes |

### Factory Method (static)

| | |
|---|---|
| **Where** | `User::generateCardNumber()`, `ReportPeriod::fromDates()` |
| **Why** | Encapsulate object construction rules |
| **Appropriate?** | Yes, lightweight |

### Enum (PHP 8.1 backed enums)

| | |
|---|---|
| **Where** | `OrderStatus`, `PaymentStatus`, `PaymentMethod` |
| **Why** | Typed status values + static helpers (`salesValues()`, `successfulValues()`) |
| **Note** | `User.role` is still a plain string (`admin`/`staff`/`member`), not an enum |

### Active Record (Eloquent)

| | |
|---|---|
| **Where** | All models; models include `booted()` saving hooks for invariants |
| **Why** | Standard Laravel approach |
| **Concern** | Business rules split between models, services, and form requests |

### Middleware (Chain of Responsibility)

| | |
|---|---|
| **Where** | `IsAdmin`, `IsStaff`, `IsMember`, `SetLocale` |
| **Why** | Role-based route protection and locale before controllers run |

### Form Request (Validation + Authorization)

| | |
|---|---|
| **Where** | Sales/admin auth modules |
| **Why** | Centralize HTTP validation; some requests also enforce role checks |

### Route Model Binding + Custom Binding (IDOR protection)

| | |
|---|---|
| **Where** | `AppServiceProvider::boot()` |
| **Bindings** | `{member}` → role member; `{staff}` → role staff; `{order}` → `Order::completedSales()` |
| **Why** | Prevent accessing wrong user types or non-refundable orders via URL tampering |

### Value Object (lightweight)

| | |
|---|---|
| **Where** | `ReportPeriod` (readonly class with `start`, `endExclusive`) |
| **Why** | Immutable date-range semantics for reporting |

### Facade (Laravel)

| | |
|---|---|
| **Where** | `DB`, `Auth`, `RateLimiter` in services/requests |
| **Why** | Framework convention |

### Builder (query scopes / constrained queries)

| | |
|---|---|
| **Where** | `Order::scopeCompletedSales()`, `Order::constrainReportableSales()`, `Product::scopeActive()` |
| **Why** | Reusable query constraints for reporting and refunds |

### Strategy-like (match expressions, not OOP Strategy)

| | |
|---|---|
| **Where** | `SalesReportService::grouping()`, `dateGroupExpression()` — DB-driver-specific SQL |
| **Why** | Adapt date grouping to sqlite/mysql/pgsql/sqlsrv in tests and production |
| **Note** | This is conditional logic, not a pluggable Strategy interface |

### **Not present:** Repository, Observer (app-level), Command, Event-driven domain, DTO classes, Policy pattern

---

## 6. Sales / Payment / Reports Architecture

### Component responsibilities

| Component | Exists because | Owns these rules |
|---|---|---|
| **Order** | Sale header and financial snapshot | `total_amount = subtotal - discount`; non-negative amounts; completed sales require payment coverage (model `saving` hook) |
| **OrderItem** | Immutable line snapshot at sale time | `line_total = quantity × unit_price`; stores bilingual product/category names |
| **Payment** | Separates money movement from order header | Amount > 0; refund ≤ amount; successful payments require `paid_at` |
| **CheckoutService** | Single checkout orchestration entry | Product availability, no duplicate lines, discount < subtotal, atomic order creation + payment |
| **CashPaymentService** | **Only production path** to complete an order | Cash ≥ total; cashier active staff/admin; creates Payment; sets Completed; awards loyalty |
| **PaymentRefundService** | Refund workflow with locking | Refund ≤ remaining; syncs order refunded total; full refund → loyalty reversal |
| **SalesAmounts** | **Financial SSOT** for net/gross/refund formulas | PHP helpers + SQL fragments used by models and reports |
| **LoyaltyPointsService** | Points tied to completed member orders | 1 point × product quantity (configurable); idempotent via `order_id`; reverse on full refund only |
| **SalesReportService** | All dashboard aggregations | What counts as a “reportable sale”; date filtering; employee/product/category/payment breakdowns |
| **SalesReportExport** | Presentation of report data for Excel | Formatting, RTL, explicit cell types (formula injection mitigation) |
| **ReportPeriod** | Correct inclusive date boundaries | Local calendar dates → UTC `[start, endExclusive)` |

### End-to-end diagrams

#### Checkout (happy path)

```mermaid
sequenceDiagram
    participant UI as Checkout Blade/JS
    participant CC as CheckoutController
    participant CR as CheckoutRequest
    participant CS as CheckoutService
    participant O as Order/OrderItem
    participant CPS as CashPaymentService
    participant P as Payment
    participant LP as LoyaltyPointsService

    UI->>CC: POST /admin/checkout
    CC->>CR: validate
    CR-->>CC: validated items, discount, cash_received, customer_id
    CC->>CS: checkout(cashier, items, ...)
    CS->>O: create Pending order + items
    CS->>O: recalculateTotals(discount)
    CS->>CPS: confirm(order, cashier, cashReceived)
    CPS->>P: create Paid payment (metadata: cash_received, change)
    CPS->>O: status Completed, completed_at
    CPS->>LP: awardForCompletedOrder (if member customer)
    CS-->>CC: fresh order
    CC-->>UI: redirect + receipt flash
```

#### Refund

```mermaid
sequenceDiagram
    participant RC as RefundController
    participant RR as RefundRequest
    participant PRS as PaymentRefundService
    participant P as Payment
    participant O as Order
    participant LP as LoyaltyPointsService

    RC->>RR: validate payment_id, refund_amount
    RR-->>RC: authorized + valid amounts
    RC->>PRS: refund(payment, amount)
    PRS->>P: lock, increment refunded_amount, maybe status Refunded
    PRS->>O: lock, sync refunded_amount from payments, maybe status Refunded
    alt full refund
        PRS->>LP: reverseForRefundedOrder
    end
    PRS-->>RC: fresh order
```

### Order lifecycle

```text
Pending ──CashPaymentService::confirm()──► Completed
Pending ──(manual/seeder/cancel)──────────► Cancelled
Completed ──partial refund───────────────► Completed (refunded_amount > 0)
Completed ──full refund──────────────────► Refunded
Refunded ──(no further refunds)────────────► Refunded
```

**Important:** In normal checkout, only `CashPaymentService::confirm()` transitions `Pending → Completed`.

### Payment creation

- Method: always `PaymentMethod::Cash` today
- `amount` = order `total_amount` (after discount)
- `metadata.cash_received` and `metadata.change_given` are audit/display fields, not separate ledger entries
- Schema supports multiple payments per order (future split payments)

### Refunds: partial vs full

| Type | Payment status | Order status | Loyalty |
|---|---|---|---|
| Partial | Stays `paid` | Stays `completed` | Points kept |
| Full | Becomes `refunded` | Becomes `refunded` | Earned points reversed |

Refunds operate on **Payment**, not individual OrderItems. Item-level refunds are not implemented.

### Financial definitions (centralized in `SalesAmounts`)

| Term | Definition |
|---|---|
| **Gross** | Sum of `orders.subtotal` |
| **Discount** | `orders.discount_amount` |
| **Total** | `subtotal - discount` → stored as `total_amount` |
| **Refund** | Sum of refunded amounts on order/payment |
| **Net** | `max(0, total - refund)` |

Product/category revenue in reports uses proportional allocation when an order has partial net remaining:

```text
line_revenue = line_total × (total - refunded) / subtotal   (when subtotal > 0 and net > 0)
```

### Reportable sale definition

A sale appears in reports when **all** of the following are true (`Order::constrainReportableSales()`):

1. `status` ∈ `{completed, refunded}`
2. `completed_at` is not null
3. Exists a payment with `status` ∈ `{paid, refunded}`

Filtered by `completed_at` within the selected `ReportPeriod`.

### Database transactions

| Location | Transaction |
|---|---|
| `CheckoutService::checkout()` | Outer `DB::transaction(..., 3)` wraps order creation + calls `CashPaymentService` |
| `CashPaymentService::confirm()` | Inner `DB::transaction(..., 3)` with `lockForUpdate()` on order |
| `PaymentRefundService::refund()` | `DB::transaction(..., 3)` locks payment + order |
| `LoyaltyPointsService` | Own transactions with `lockForUpdate()` on member |

**Note:** Nested transactions exist (checkout wraps payment). Laravel uses savepoints; this is intentional deferred complexity.

### Preventing duplicated business logic

1. **`SalesAmounts`** — shared net SQL/PHP for models + `SalesReportService`
2. **`Order::constrainReportableSales()`** — single report scope
3. **`OrderStatus::salesValues()` / `PaymentStatus::successfulValues()`** — shared status sets
4. **`CashPaymentService::confirm()`** — single order completion path for live checkout
5. **Tests** — `SalesReportsTest`, `CashCheckoutTest`, `SalesAmountsTest` enforce parity

---

## 7. Database Architecture

### Core tables (sales-related)

#### `orders`

| Column | Purpose |
|---|---|
| `employee_id` | FK → `users`, **restrictOnDelete** (employee attribution) |
| `customer_id` | FK → `users`, nullable, **nullOnDelete** (member or walk-in) |
| `status` | string backed by `OrderStatus` enum |
| `subtotal`, `discount_amount`, `refunded_amount`, `total_amount` | Financial snapshot |
| `completed_at` | Sale timestamp for reporting |

**Removed:** `payment_method` column (dropped after payments backfill migration).

**Indexes:** `(status, completed_at)`, `(employee_id, status, completed_at)`, `(status, created_at)`

#### `order_items`

Snapshot fields: bilingual product/category names, `quantity`, `unit_price`, `line_total`.

FKs: `order_id` cascade; `product_id`/`category_id` null on delete (preserve history if catalog changes).

#### `payments`

| Column | Purpose |
|---|---|
| `method` | e.g. `cash` |
| `status` | `pending`, `paid`, `failed`, `refunded` |
| `amount` | Paid amount applied to order |
| `refunded_amount` | Cumulative refunds |
| `paid_at` | Required for successful payments |
| `provider`, `transaction_id` | External/seeder identifiers; unique `(provider, transaction_id)` |
| `metadata` | JSON — cash received, change, migration flags |

#### `loyalty_points_history`

| Column | Purpose |
|---|---|
| `user_id` | cascade delete |
| `order_id` | nullable FK → orders (added 2026-08-30) for idempotent earn/reverse |
| `points` | signed integer |
| `type` | earned, redeemed, adjusted, expired |
| `balance_after` | denormalized snapshot |
| `created_by` | nullable FK → users set null |

### Other important tables

- **`users`** — `role` enum string, `points_balance`, `member_card_number`, `is_active`
- **`products`**, **`categories`** — bilingual catalog
- **`rewards`** — membership rewards (not wired into checkout)

### Migrations added for sales (2026-08-30)

1. `2026_08_30_000000_create_orders_table.php` — orders + order_items
2. `2026_08_30_000001_add_orders_created_status_index.php` — pending/cancelled stats index
3. `2026_08_30_000002_create_payments_table.php` — payments + **backfill from orders.payment_method** + drop column
4. `2026_08_30_000003_add_order_id_to_loyalty_points_history_table.php`

### Integrity rules by layer

| Layer | Examples |
|---|---|
| **Database** | FK constraints, unique indexes, decimal columns |
| **Model** | `Order`, `Payment`, `OrderItem` `saving` hooks throw `DomainException` on invalid amounts |
| **Service** | Checkout/refund validation via `ValidationException` |
| **Form Request** | HTTP-level rules + refund amount caps |

---

## 8. Security & Authorization

### Authentication

- Session-based Laravel auth (`Auth::attempt` in `LoginRequest`)
- Login requires `is_active = true`
- Deactivated account with valid password gets distinct `auth.inactive` message
- Rate limiting: 5 attempts/minute per email+IP (`LoginRequest` + route throttle on login/register)
- Registration creates `role = member` with explicit privileged field assignment (not mass-assigned)

### Authorization mechanisms (no Policies)

| Mechanism | Used for |
|---|---|
| **`auth` middleware** | All protected routes |
| **`staff` middleware** | Admin area; allows `staff` **and** `admin` |
| **`admin` middleware** | Reports, staff CRUD, destructive deletes |
| **`member` middleware** | Member portal (`role === member` strictly) |
| **Form Request `authorize()`** | Refunds (staff/admin), staff forms (admin only) |
| **Custom route bindings** | `{member}`, `{staff}`, `{order}` scoped queries |
| **Controller guards** | e.g. `StaffController::destroy` blocks self-delete and staff with sales; `MemberController::adjustPoints` aborts if not member |

### Module access matrix

| Module | Guest | Member | Staff | Admin |
|---|---|---|---|---|
| Public site | ✓ | ✓ | ✓ | ✓ |
| Member portal | ✗ | ✓ | ✗ | ✗ |
| Admin dashboard | ✗ | ✗ | ✓ | ✓ |
| Checkout / Refunds | ✗ | ✗ | ✓ | ✓ |
| Reports | ✗ | ✗ | ✗ | ✓ |
| Staff management | ✗ | ✗ | ✗ | ✓ |
| Member admin (view/edit) | ✗ | ✗ | ✓ | ✓ |
| Member delete / Product delete | ✗ | ✗ | ✗ | ✓ |

### IDOR protection examples

- `GET /admin/members/{staff}/edit` → **404** (`{member}` binding requires role member)
- `GET /admin/refunds/{pendingOrder}` → **404** (`{order}` binding requires completed sale)
- Refund payment must belong to route order (`RefundRequest` + controller lookup)

### Mass assignment protection

`User` fillable is limited to `name, email, phone, password`. Privileged fields (`role`, `is_active`, `points_balance`, `member_card_number`) are set via explicit assignment in controllers/seeders.

---

## 9. Validation Architecture

### Three intentional layers

| Layer | Type | Examples |
|---|---|---|
| **Form Request** | HTTP / input shape | `CheckoutRequest`: items array, distinct product IDs, cash_received > 0 |
| **Service** | Business workflow | `CheckoutService`: discount < subtotal; `CashPaymentService`: cash ≥ total, order pending |
| **Model `saving`** | Persistence integrity | `Order`: refund ≤ total; `Payment`: amount > 0 |

### Duplicate validation (by design)

Refund amounts are checked in:

1. `RefundRequest::withValidator()` — UX-friendly early rejection
2. `PaymentRefundService::refund()` — authoritative business guard inside transaction

This is appropriate: HTTP layer for forms, service layer for API-safe enforcement.

### Validation location inconsistencies

| Controller | Validation approach |
|---|---|
| Checkout, Refund, Reports, Staff | Form Request ✓ |
| Product CRUD | Private `validateProduct()` on controller |
| Member update / points | Inline `$request->validate()` on controller |

**Recommendation (not current convention):** migrate Product/Member to Form Requests for consistency.

---

## 10. Testing Architecture

### Structure

| Type | Base class | Database |
|---|---|---|
| Feature (most) | `AuditTestCase` | SQLite `:memory:` + `RefreshDatabase` |
| Feature (Example) | `TestCase` | Default |
| Unit | `TestCase` | N/A for `SalesAmountsTest` |

### Key helpers

- **`AuditTestCase::makeUser()`** — creates users with explicit role/privileged fields (mirrors production assignment pattern)
- **`InteractsWithSales`** — `makeProduct()`, `makePendingOrder()`, `makeCompletedOrder()`

### Test coverage map (87 tests, 475 assertions — all passing at analysis time)

| Area | Test file(s) |
|---|---|
| Checkout & payment | `CashCheckoutTest` (12) |
| Refunds | `RefundTest` (8) |
| Reports & Excel | `SalesReportsTest` (13) |
| Loyalty | `LoyaltyPointsTest` (4) |
| Financial helpers | `SalesAmountsTest` (2) |
| Seeder | `SalesTestSeederTest` (2) |
| Staff admin | `StaffManagementTest` (5) |
| Authorization / IDOR | `AuthorizationIdorTest`, auth tests |
| Integrity flows | `FeatureFlowsAndIntegrityTest` |

### Conventions for new tests

1. Extend **`AuditTestCase`** for DB feature tests
2. Use **`InteractsWithSales`** for order/payment scenarios
3. Set explicit **`role`** via `makeUser()`, never mass-assign privileged fields
4. Test **admin vs staff vs member** access for new routes
5. For financial features, assert **report totals** not just DB rows
6. Run `php artisan test` (SQLite in-memory per `phpunit.xml`)

---

## 11. Frontend / Blade Architecture

### Layouts

| Layout | Used by |
|---|---|
| `layouts/app.blade.php` | Public pages, auth |
| `layouts/admin.blade.php` | All `/admin/*` pages |
| `layouts/member.blade.php` | Member portal |

All layouts set `lang` and `dir` from `app()->getLocale()` (RTL for Arabic).

### Asset pipeline

- **Vite** compiles `resources/scss/app.scss` + `resources/js/app.js`
- **`public/build/` is gitignored** — run `npm run build` on deploy
- **`@vite()`** in layouts; tests use `$this->withoutVite()`

### JavaScript organization

| JS location | Purpose |
|---|---|
| `resources/js/app.js` | Global: alerts, sidebar, delete modal, menu tabs, dashboard counters |
| Inline `@push('scripts')` in Blade | Module-specific: checkout cart, reports dashboard/chart/export |

There is **no SPA framework**. Reports and checkout use vanilla JS / jQuery in Blade.

### Admin module UI structure

| Module | View | Frontend notes |
|---|---|---|
| **Checkout** | `admin/checkout/index.blade.php` | Client-side cart Map, totals, change calculation; posts hidden `items[n]` fields |
| **Refunds** | `index` + `show` | Server-rendered tables; form POST for refund |
| **Reports** | `admin/reports/index.blade.php` | Fetches JSON from `/admin/reports/data`; canvas chart; export via fetch blob |
| **Staff** | CRUD blades + `_form` partial | Uses `<x-field-error>` / `<x-validation-summary>` components |

### Blade components

- `resources/views/components/field-error.blade.php`
- `resources/views/components/validation-summary.blade.php`

Registered as anonymous Blade components (`<x-field-error field="..." />`).

### SCSS

Single `app.scss` imports Bootstrap 5 and contains:

- Brand tokens (`--fg-blue`, `--fg-cream`, etc.)
- Public site, admin sidebar, checkout panels, reports dashboard, validation styles

---

## 12. Localization Architecture

### Locale selection

`SetLocale` middleware (every web request):

1. `?lang=ar|en` query param → saved to session
2. Else session locale
3. Fallback: `config('app.locale')`, validated against `['ar','en']`
4. **Defaults to `'ar'`** if session value invalid

### Translation sources

| Source | Used for |
|---|---|
| `lang/en.json`, `lang/ar.json` | Short UI strings (`__()` without file prefix) |
| `lang/{locale}/*.php` | Module strings: `checkout`, `refunds`, `reports`, `staff`, `loyalty`, `validation` |
| Blade | `__('checkout.title')`, `@lang`, `@yield` titles |

### RTL

- HTML `dir="rtl"` when locale is `ar`
- SCSS `[dir="rtl"]` overrides for forms/selects
- Excel: `SalesReportExport` calls `$sheet->setRightToLeft(true)` for Arabic

### Adding new translations

1. **Module-specific strings** → `lang/en/{module}.php` + `lang/ar/{module}.php`
2. **Shared UI labels** → `lang/en.json` + `lang/ar.json`
3. Use `__()` in Blade/controllers; never hardcode user-visible Arabic/English in sales modules
4. For reports/export headers, use `__('reports.*')` keys

### Remaining hardcoded Arabic (public site)

`layouts/app.blade.php` brand subtext `فنجان – قهوة الروح` is hardcoded (public marketing, not sales module).

---

## 13. Project Conventions

### Confirmed conventions (follow these)

| Topic | Convention |
|---|---|
| **Sales business logic** | Add/modify services in `app/Sales/` or `app/Reports/` — not controllers |
| **Order completion** | Only through `CashPaymentService::confirm()` for live checkout |
| **Financial formulas** | Use `SalesAmounts` — never duplicate net SQL |
| **Reportable sales** | Use `Order::constrainReportableSales()` or `scopeCompletedSales()` |
| **Status values** | Use enums in `app/Enums/` with static helper methods |
| **Privileged user fields** | Explicit assignment after `fill()` — never add to `$fillable` |
| **Admin destructive actions** | Place behind `admin` middleware group in `routes/web.php` |
| **IDOR-sensitive routes** | Use/customize route bindings in `AppServiceProvider` |
| **Transactions** | Wrap multi-step money operations in `DB::transaction` with row locks where needed |
| **Tests** | Extend `AuditTestCase`, use `InteractsWithSales` for sales scenarios |
| **Translations** | Module PHP files + JSON; support EN and AR |
| **New payment methods** | Extend `PaymentMethod` enum; create dedicated service (mirror `CashPaymentService`); store method on `Payment` |
| **New reports** | Add method to `SalesReportService`; wire export in `SalesReportExport`; add test in `SalesReportsTest` |

### Recommended improvements (NOT current rules)

- Extract Form Requests for `ProductController` and `MemberController`
- Replace nested transactions with a single transaction boundary per use case
- Introduce `UserRole` enum for consistency with order/payment enums
- Add Policies if authorization rules grow beyond middleware + bindings
- Commit or CI-build `public/build` OR document deploy build step prominently (already gitignored)

---

## 14. Technical Debt & Risks

### Critical

| Item | Location | Why it matters |
|---|---|---|
| **Cash-only production path** | `PaymentMethod::Cash` only | No card/digital payments — blocks real POS if cards required |
| **Branch merged but deploy checklist** | `public/build` gitignored | Missing `npm run build` breaks admin CSS/JS in production |

### Important

| Item | Location | Why it matters |
|---|---|---|
| **Nested transactions** | CheckoutService + CashPaymentService | Harder reasoning; savepoint reliance |
| **No inventory tracking** | Products have no stock | Overselling possible |
| **Payment-level refunds only** | PaymentRefundService | Cannot refund individual items |
| **Validation split** | Controllers vs Form Requests | Inconsistent patterns increase bug risk |
| **Dashboard not sales-aware** | DashboardController | Admin dashboard stats exclude sales KPIs |

### Minor

| Item | Location | Notes |
|---|---|---|
| **`orders.payment_method` removed** | Migration 000002 | Historical; payments table is canonical |
| **Inline JS in Blade** | checkout, reports | Works but harder to unit test |
| **Default locale fallback to `ar`** | SetLocale | May surprise EN-first developers |
| **Commit message vs scope** | Git history | Sales stack commit titled “report pages” |

### Intentional / Deferred

| Item | Rationale |
|---|---|
| Card gateways / split payments | Schema ready (`payments` table); implementation deferred |
| Item-level refunds | Documented in `docs/sales-testing.md` |
| Dashboard query optimization | Out of sales MVP scope |
| `SalesTestSeeder` in production | Guarded with `abort_if(production)` |
| Tax lines | Not in schema |

---

## 15. Architecture Decision Summary

| Decision | Evidence / rationale |
|---|---|
| **Service layer for sales** | Multi-step money flows too complex for fat controllers; implemented in `app/Sales/` |
| **Separate Order and Payment** | Supports future split payments; migration backfilled then removed `orders.payment_method` |
| **Payment-level refunds** | Simpler than item allocation; documented limitation |
| **`SalesAmounts` centralization** | Prevents report/checkout drift; tested in unit + feature tests |
| **Shared report scope** | `constrainReportableSales()` ensures dashboard = export = SQL aggregates |
| **Route binding for IDOR** | `{order}` only resolves completed sales — verified in `RefundTest` |
| **Model saving hooks** | Last-line defense even if service bypassed |
| **Multi-layer validation** | HTTP + service + model for money operations |
| **Bilingual snapshots on OrderItem** | Reports stay accurate if product renamed later |
| **Loyalty tied to `order_id`** | Idempotent award/reversal per order |
| **No repository pattern** | Team chose pragmatic Laravel/Eloquent directly |
| **PhpSpreadsheet for export** | Server-side Excel with RTL + explicit cell types |

---

## 16. Working on This Project

### If I need to add a new feature, where should I start?

```text
1. Route          → routes/web.php (correct middleware group)
2. Controller     → app/Http/Controllers/... (keep thin)
3. Form Request   → app/Http/Requests/... (preferred for validation + authorize)
4. Service        → app/Sales/ or app/Reports/ if business logic spans models/DB
5. Model          → only if new entities, relationships, scopes, or invariants
6. Migration      → database/migrations/ (never rewrite old migrations)
7. Views          → resources/views/... + SCSS in app.scss if needed
8. Translations   → lang/en/* + lang/ar/* (+ json if shared UI)
9. Tests          → tests/Feature/... extending AuditTestCase
```

### Things an AI agent must know before modifying this project

1. **Never mass-assign** `role`, `is_active`, `points_balance`, or `member_card_number` on `User`.
2. **Do not complete orders** outside `CashPaymentService::confirm()` unless writing tests/seeders that intentionally mirror production flow.
3. **Use `SalesAmounts`** for any new net/gross/refund calculation in PHP or SQL.
4. **Use `Order::constrainReportableSales()`** for any new report querying sales.
5. **Respect route bindings** in `AppServiceProvider` — changing `{member}`/`{order}` affects IDOR security.
6. **`staff` middleware includes admins** — do not assume staff-only excludes admin.
7. **Reports are admin-only** — staff cannot access `/admin/reports`.
8. **Refunds require completed sales** — pending orders must not resolve on refund routes.
9. **Full refund reverses loyalty; partial does not** — changing this is a business rule change requiring test updates.
10. **Run tests** with `php artisan test` (SQLite memory DB).
11. **Do not run `SalesTestSeeder` in production** — it aborts, but do not remove the guard.
12. **Do not rewrite historical migrations** — add new migrations for schema changes.
13. **Build frontend** after SCSS/JS changes: `npm run build`.
14. **Match bilingual patterns** — products/orders store `_en` and `_ar` fields where snapshots matter.
15. **Check validation layer** — if adding money rules, validate in service *and* consider Form Request for UX.

### Adding a new payment method (guide)

```text
1. Add case to app/Enums/PaymentMethod.php
2. Create app/Sales/{Method}PaymentService.php (mirror CashPaymentService)
3. Branch in CheckoutService (or strategy selector) to call correct service
4. Add translation keys in lang/*/reports.php for payment_methods.{value}
5. Update checkout UI if user selects method
6. Add feature tests parallel to CashCheckoutTest
```

### Adding a new report (guide)

```text
1. Add aggregation method to SalesReportService (use salesOrders()/salesItems())
2. Include in dashboard() array if shown on page
3. Add export case in SalesReportExport::data()
4. Add report key to SalesReportRequest rules
5. Wire UI in admin/reports/index.blade.php
6. Add tests in SalesReportsTest (JSON + export + totals parity)
```

---

## Appendix: External Packages Influencing Architecture

| Package | Influence |
|---|---|
| `laravel/framework` | MVC, Eloquent, middleware, Form Requests, testing |
| `phpoffice/phpspreadsheet` | Excel export structure in `SalesReportExport` |
| `simplesoftwareio/simple-qrcode` | Member QR features (outside sales core) |
| `bootstrap` / `@popperjs/core` | UI components, modals, layout |
| `jquery` | DOM utilities in `app.js` and inline scripts |

---

## Related Documentation

- [`docs/sales-testing.md`](sales-testing.md) — development seeder, test accounts, expected report totals
- [`docs/queue-and-scheduler.md`](queue-and-scheduler.md) — Cron-driven queue worker, invariants, production rollout
- [`docs/web-push.md`](web-push.md) — VAPID configuration, key handling, `push_subscriptions` data model

---

*End of architecture document. Update this file when making structural changes to sales, auth, or routing.*
