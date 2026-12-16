---
name: new-feature
description: Add a page, endpoint, admin screen or member feature to Finjan by following the project's existing patterns. That covers the route group and middleware, a thin controller, a FormRequest, a service class, bilingual views and feature tests written first. Use when building something new in the app, not when fixing a bug in existing code.
---

# Add a feature

## Before writing code

1. Read `AGENTS.md`, especially "Roles and access" and "Business rules agents must not break".
2. If the feature touches money, payments, refunds, loyalty points or reports, follow the `sales-change` skill as well.
3. Find the closest existing feature and copy its shape. For an admin CRUD screen, coupons is the reference:

| Piece | Coupons example |
|---|---|
| Route | `Route::resource('coupons', AdminCoupon::class)->except(['show'])` in the nested `admin` group of `routes/web.php`, giving the names `admin.coupons.*` |
| Controller | `app/Http/Controllers/Admin/CouponController.php` |
| Validation | `app/Http/Requests/Admin/CouponRequest.php` |
| Logic | `app/Shop/CouponService.php` |
| Views | `resources/views/admin/coupons/{index,create,edit,_form}.blade.php` |
| Tests | `tests/Feature/Shop/AddressAndCouponAdminTest.php` |

## Steps

1. **Decide who can use it.** That choice picks the route group:

   | Audience | Group | Route names |
   |---|---|---|
   | Guest | public routes | — |
   | Member | `/member`, with `auth` + `member` + `verified` | `member.*` |
   | Staff and admin | `/admin`, with `auth` + `staff` | `admin.*` |
   | Admin only | the nested `admin` group inside `/admin` | `admin.*` |

   Anything destructive goes in the admin-only group.

2. **Write the test first**, in `tests/Feature/<Area>/`.
   - Extend `Tests\AuditTestCase`, or `Tests\Feature\Shop\ShopTestCase` for shop features.
   - Cover every role that can reach the route, at least one role that must be refused, and the outcome (a database row, a redirect with a message, a JSON field).
   - Run it and watch it fail for the right reason.

3. **Migration, only if the schema changes.** Run `php artisan make:migration <name>`.
   - Use English table and column names.
   - Give it a working `down()`.
   - Store customer-visible catalog text as `_en`/`_ar` column pairs.
   - Never edit a migration that has already shipped.

4. **Route.**
   - Name the route.
   - Constrain numeric ids with `whereNumber('id')` or use model binding.
   - Give a public or costly POST a `throttle:` limit; copy the nearest existing one.

5. **Validation.** Put it in a FormRequest under `app/Http/Requests/{Admin,Auth,Shop}/`, with `rules()`, `authorize()` and translated `attributes()` where they help. The controller reads `$request->validated()`.

6. **Logic.** Work that spans several models, writes in more than one step, or holds a business rule belongs in a class under `app/Sales/`, `app/Shop/`, `app/Reports/`, `app/Push/` or a new domain folder.
   - Inject it through the constructor and keep the controller thin.
   - Wrap multi-step writes in `DB::transaction`.

7. **Views.**
   - Extend the layout that matches the audience: `layouts.app` (public), `layouts.member` or `layouts.admin`.
   - Pull all text from `lang/` (see `bilingual-ui`).
   - Put styles in `resources/scss/app.scss` using the existing `--fg-*` variables.
   - Put JavaScript in a module under `resources/js/`, imported and initialized in `resources/js/app.js`. Build DOM from data with `textContent`, never `innerHTML`.

8. **Config.** New settings go in `config/*.php` via `env()`, with a safe empty default in `.env.example`. A feature that depends on a third-party or paid service is off when its key is empty.

9. **Finish.** Run the `verify-change` skill and fix what it reports. If the feature changes a fact in `AGENTS.md` or `docs/`, update it.
