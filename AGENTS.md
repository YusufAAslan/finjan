# Agent instructions (Finjan)

Shared rules for every AI coding agent (Claude Code, Cursor, Codex) and every human contributor.
The full architecture reference is [`docs/architecture.md`](docs/architecture.md); read its sections 13 and 16 before changing business logic.

## Commands

```bash
php artisan test                      # full suite: in-memory SQLite (phpunit.xml), no DB setup needed
php artisan test --filter=SalesReportsTest
npm run build                         # Vite assets; public/build is gitignored, so deploys must build
npm run dev                           # Vite dev server
php artisan migrate --seed            # local MySQL with demo data
vendor/bin/pint path/to/File.php      # format only the files you touch
```

CI (`.github/workflows/ci.yml`) runs `php artisan test` on PHP 8.4 after `npm run build`. Green CI is required before merging.

## Where code goes

| Area | Folder |
|---|---|
| Checkout, payments, refunds | `app/Sales/` (`CheckoutService`, `CashPaymentService`, `SalesAmounts`) |
| Online ordering, cart, coupons | `app/Shop/` |
| Sales reports and Excel export | `app/Reports/` (`SalesReportService`, `SalesReportExport`) |
| Web push and campaigns | `app/Push/` (see [`docs/web-push.md`](docs/web-push.md)) |
| Status values | `app/Enums/` |
| HTTP layer | `app/Http/Controllers/` (thin), validation in `app/Http/Requests/` |
| Queue and scheduler | see [`docs/queue-and-scheduler.md`](docs/queue-and-scheduler.md) |

`app/AI/` and `app/WhatsApp/` are reserved for upcoming integrations and are empty today.

## Business rules agents must not break

1. Never mass-assign `role`, `is_active`, `points_balance` or `member_card_number` on `User`; assign them explicitly after `fill()`.
2. Orders are completed only through `CashPaymentService::confirm()`.
3. Every net/gross/refund calculation goes through `SalesAmounts`; every sales report query uses `Order::constrainReportableSales()`.
4. Route bindings in `AppServiceProvider` protect against IDOR; changing `{member}` or `{order}` bindings is a security change.
5. The `staff` middleware also admits admins. Reports and destructive actions sit behind the `admin` group.
6. A full refund reverses loyalty points; a partial refund does not. Changing this is a business-rule change and needs test updates.
7. Multi-step money operations run in `DB::transaction` with row locks where needed.
8. Never rewrite a shipped migration; add a new one. Never run `SalesTestSeeder` in production.

## Testing standard

- Every behavior change ships with a test in `tests/Feature/`, extending `AuditTestCase` (use `InteractsWithSales` for sales scenarios).
- Write the failing test first, then the change.
- One behavior per test, named after it; assert the outcome (database row, status, JSON field, points balance), not only a 200.
- No real network in tests: web push uses VAPID keys set in the test config.

## Style and language

- Code, class names, columns and commit messages in English. User-facing text through `lang/en` and `lang/ar` (Arabic is the default locale, RTL).
- The repository is not Pint-clean yet. Do not reformat files you are not changing.
- One concern per pull request. PR body: `## Summary` (why) and `## Test plan` (commands actually run).
