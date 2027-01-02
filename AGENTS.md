# Agent instructions (Finjan)

Rules for every AI coding agent (Claude Code, Cursor, Codex, Copilot) and every human contributor.
Each line here is checked against the code. When a change makes one untrue, fix this file in the same PR.

Finjan is a bilingual (Arabic/English) coffee-shop platform: public menu and storefront, online ordering, loyalty club, cash POS, sales reports and web push. Stack: Laravel 13, PHP 8.4, Blade with Bootstrap 5 and jQuery, Vite with Sass, PHPUnit 12. Production runs on Hostinger shared hosting, which has no long-running processes, only cron.

## Commands

```bash
composer setup                          # first run: install, .env, app key, migrate, build assets
composer dev                            # server + queue listener + log tail (pail) + Vite, together
php artisan migrate --seed              # local demo data (the demo seeders abort in production)
php artisan test                        # full suite on in-memory SQLite (phpunit.xml): no database to set up
php artisan test --filter=RefundTest    # one class or one method
vendor/bin/pint path/to/File.php        # format only the files you touch
php .claude/skills/verify-change/scripts/lang-parity.php   # en and ar translation keys in sync
npm run build                           # Vite assets; public/build is gitignored, so every deploy builds
```

CI (`.github/workflows/ci.yml`, GitHub Actions) checks translation parity, builds the assets and runs `php artisan test` on PHP 8.4. Merge a PR only when CI is green.

## Project map

| Area | Where |
|---|---|
| Sales: checkout, cash payments, refunds, loyalty points | `app/Sales/`: `CheckoutService`, `CashPaymentService`, `PaymentRefundService`, `LoyaltyPointsService`, `SalesAmounts` |
| Online ordering: cart, pricing, coupons, order workflow | `app/Shop/`: `CartService`, `CartPricer`, `CouponService`, `OnlineCheckoutService`, `OrderWorkflow` |
| Sales reports and Excel export | `app/Reports/`: `SalesReportService`, `SalesReportExport`, `ReportPeriod` |
| Web push and campaigns | `app/Push/` ([`docs/web-push.md`](docs/web-push.md)) |
| AI menu assistant ("Ask Finjan") | `app/AI/`: `MenuAssistant` (prompt and answer checks), `GroqAssistantModel` (the only class that calls Groq through Laravel HTTP) and the `AssistantModel` interface ([`docs/ai-menu-assistant.md`](docs/ai-menu-assistant.md)) |
| Cup photo readings ("The Cup's Secret") | `app/AI/`: `CupReader` (credit limit, idempotency, prompt) and `HostingerVisionModel` (the only class that calls Hostinger AI Router) ([`docs/cup-reading.md`](docs/cup-reading.md)) |
| Status values | `app/Enums/` (backed enums with helper methods) |
| HTTP | `app/Http/Controllers/` (thin), `app/Http/Requests/{Admin,Auth,Shop}/`, `app/Http/Middleware/` |
| Routes and schedule | `routes/web.php` (all HTTP routes), `routes/console.php` (schedule), middleware aliases in `bootstrap/app.php` |
| Artisan commands | `finjan:create-admin`, `shop:prune-carts` (`app/Console/Commands/`) |
| Views and assets | `resources/views/` (layouts `app`, `admin`, `member`), `resources/scss/app.scss`, `resources/js/` |
| Translations | `lang/{en,ar}/*.php`, `lang/{en,ar}.json` |

Documentation:
- [`docs/architecture.md`](docs/architecture.md): read sections 13 (conventions) and 16 (working on the project) before you change business logic.
- [`docs/queue-and-scheduler.md`](docs/queue-and-scheduler.md): background work without a worker process.
- [`docs/web-push.md`](docs/web-push.md): web push.
- [`docs/ai-menu-assistant.md`](docs/ai-menu-assistant.md): the AI menu assistant, its safety checks and its cost limits.
- [`docs/cup-reading.md`](docs/cup-reading.md): cup photo readings, their credit limit and abuse protection.
- [`docs/sales-testing.md`](docs/sales-testing.md): the sales dataset and the report totals it should produce.

## Roles and access

- `users.role` is `admin`, `staff` or `member`. The middleware aliases `admin`, `staff` and `member` are in `bootstrap/app.php`. **`staff` also admits admins.** `EnsureUserIsActive` runs on every web request.
- `/admin/*` needs `auth` + `staff`. Its nested `admin` group holds reports, staff management, coupons, push campaigns and every destructive action, such as deleting members or products.
- `/member/*`, checkout and requesting a cup reading need `auth` + `member` + `verified`.
- Login, registration, password reset, placing an order, requesting a cup reading, applying a coupon and adding, changing or clearing cart items have `throttle:` limits (removing a coupon has none). Give any new public or costly endpoint one too.
- The `{member}` and `{order}` route bindings in `AppServiceProvider` protect against IDOR. Changing them is a security change.

## Business rules agents must not break

1. Never mass-assign `role`, `is_active`, `points_balance` or `member_card_number` on `User`. Assign them explicitly after `fill()`, and never add them to `$fillable`.
2. Orders are completed only through `CashPaymentService::confirm()`. POS checkout and `OrderWorkflow::complete()` both go through it.
3. Every net, gross or refund calculation goes through `SalesAmounts`. Every sales report query uses `Order::constrainReportableSales()`.
4. Refunds apply only to completed sales. A full refund reverses loyalty points and a partial refund does not; changing that is a business-rule change and needs test updates.
5. Multi-step money and stock operations run in `DB::transaction`, with row locks where they are needed.
6. Never edit a shipped migration; add a new one, with a working `down()`.
7. Never run the demo seeders in production, and never remove their production guards.

## Localization

- There are two locales: `ar` (right-to-left) and `en`. The default comes from `APP_LOCALE` (`en` in `.env.example`). Visitors switch with `?lang=ar` or `?lang=en`, which `SetLocale` saves in the session.
- Keep user-facing text out of PHP and Blade literals:
  - module strings go in `lang/{en,ar}/<module>.php`;
  - shared strings go in `lang/{en,ar}.json`, keyed either by the English text (`__('Save')`) or by a dotted key (`__('nav.home')`, `__('messages.created')`). Laravel checks the JSON file before the PHP group files.
- Catalog data is bilingual in columns (`name_en`, `name_ar`, …). Order items keep a snapshot in `product_name_en` and `product_name_ar`.
- Add every new key in both languages, run the lang-parity script, and check each changed page with `?lang=ar` and `?lang=en`. RTL fixes go under `[dir="rtl"]` in `app.scss`.

## Testing

- Behavior goes in `tests/Feature/`; pure logic goes in `tests/Unit/` (example: `SalesAmountsTest`).
- Base classes:
  - **`Tests\AuditTestCase`** (`RefreshDatabase`, `withoutVite()`) provides `makeUser(['role' => …])` and `makeCategory()`.
  - Through `InteractsWithSales`, it also provides `makeProduct()`, `makePendingOrder()` and `makeCompletedOrder()`.
  - **`Tests\Feature\Shop\ShopTestCase`** adds `makeAddress()`, `makeCoupon()` and `placeOrder()`.
- Factories: `UserFactory`, `OrderFactory`, `PaymentFactory`. Prefer the helpers above for domain data.
- Business logic is test-first: write the failing test, watch it fail for the right reason, then change the code. A bug fix includes a regression test that fails before the fix.
- Test one behavior per test, name the test after it, and assert the outcome (a database row, a status, a JSON field, a points balance), not only a 200.
- Test role-sensitive routes as guest, member, staff and admin.
- Tests never touch the network: no real API keys, and outbound HTTP is faked.

### Test execution strategy

Use a tiered testing approach to optimize development speed without compromising regression safety.

During development:

- Run only the directly relevant tests for small, isolated changes.
- Use `php artisan test --filter=TestName` or specify the relevant test file.
- Run Pint on modified PHP files.
- Include indirectly affected tests when shared components or dependencies are involved.

The full test suite is required when:

- Changes affect application-wide behavior.
- Middleware, authentication, authorization, routing or bootstrap configuration changes.
- Database schema or shared business logic changes.
- Multiple modules or integration points are affected.
- The impact of a change cannot be confidently isolated.

Before merge or deployment:

- GitHub Actions must run the complete test suite.
- Never consider a branch fully verified based only on targeted tests.

Reporting. Always report:

- Tests executed and their results.
- Tests intentionally skipped.
- Whether the full suite is required before merging.

Never claim that all tests pass unless the complete suite was executed.

## Dependencies and external services

- Use free and open-source tools and packages only. Adding a paid SaaS, a paid API or a paid package needs the owner's explicit approval.
- A feature that calls a third-party or paid API must be optional: configured in `.env`, switched off when the key is empty, and fully tested with fakes.
- The public catalog (`Product::catalog()`, used by the home and menu pages) is cached for 60 s. `Product::forgetCatalog()` clears it once the current transaction commits. Model events call it on every `Product` create, update (including `increment()` and `decrement()`) and delete, and on every `Category` save and delete.
- Query-builder writes skip model events, so call `Product::forgetCatalog()` after them, as `OrderWorkflow::restock()` does.
- The AI assistant shows the pattern: without `GROQ_API_KEY`, the widget is hidden outside local and the endpoint returns 503; local public pages show the widget, but answering still requires the key. Tests use `tests/Fakes/FakeAssistantModel.php`, and `GroqAssistantModelTest` uses `Http::fake()` so tests never call the network.
- Production has no Redis, no Supervisor and no websocket server. Production is meant to use the `file` cache and needs the `database` queue for web push, drained every minute by the scheduler through Cron ([`docs/queue-and-scheduler.md`](docs/queue-and-scheduler.md)). Don't assume the server is already set up that way: check it.
- `.npmrc` sets `ignore-scripts=true`; keep it. Commit `composer.lock` and `package-lock.json` together with any dependency change.

## Security and secrets

- Never commit `.env`, keys or credentials. Code reads secrets with `config()`, and only files in `config/` call `env()`.
- Never log, return or display secrets, tokens, passwords or password-reset links.
- Production admins are created with `php artisan finjan:create-admin`, not with seeders.
- New validation goes in FormRequest classes, and controllers read `$request->validated()`. Some older controllers (`ProductController`, `MemberController` and others) still call `$request->validate()` inline; don't extend that pattern. Never pass `$request->all()` to a model.
- Only `X-Forwarded-Proto` is trusted from the proxy. Hostinger already puts the visitor's IP in `REMOTE_ADDR`, so don't trust `X-Forwarded-For`: it lets visitors forge their IP and get around rate limits. Also, requests are accepted only for the `APP_URL` host and its subdomains (`bootstrap/app.php`). In production, `APP_URL` must match the public domain, or every request gets a 400.
- Blade output is escaped (`{{ }}`). Use `{!! !!}` only for HTML you built and trust.

## Git and pull requests

- Branch from `main` with a short kebab-case name (`fix-cart-overflow`, `feature/coupons`). Never push to `main`, and never force-push a shared branch.
- Commit subjects are in English, in the imperative, and under 72 characters. The body says why.
- One concern per PR. The PR body has two sections:
  - `## Summary`: bullets that explain the why;
  - `## Test plan`: a checklist of the commands actually run and the manual checks.
- Call out migrations, new dependencies, new `.env` variables and anything that changes money, points or permissions.
- AI agents commit, push or open a PR only when asked to.

## Independent review

Passing tests do not replace a review by someone who did not write the change. Before merge, a change needs an independent review when it touches any of these:

- money, stock, loyalty points or sales reports;
- authentication, roles, route bindings, rate limits, or proxy and host settings;
- a database migration;
- more than about 300 changed lines of code, not counting docs, lock files and translations.

How:

- The reviewer starts with a fresh context: a new session on the branch, not the one that wrote the code. In Claude Code, commit first, then run `git fetch origin main` and `/code-review high origin/main...HEAD`; add `/security-review` when access rules or customer input changed.
- The reviewer reports findings and edits nothing. The author fixes them, with a regression test for each real bug, and runs `verify-change` again.
- The PR's `## Test plan` says who or what reviewed the change and what was found.

## Definition of done

- [ ] Tests added or updated, and the tests required by Testing → Test execution strategy are green
- [ ] `vendor/bin/pint --test` passes on every PHP file you touched
- [ ] Text changed: lang parity is OK, and the page was checked with `?lang=ar` and `?lang=en`
- [ ] JS, SCSS or views changed: `npm run build` passes
- [ ] New `.env` variables are in `.env.example` with safe empty defaults
- [ ] Independent review done, if "Independent review" requires it
- [ ] This file and `docs/` still match the code

## Playbooks

Step-by-step workflows live in `.claude/skills/*/SKILL.md`. Claude Code loads them as skills; other agents can read them as plain Markdown.

| Playbook | Use it to |
|---|---|
| [`verify-change`](.claude/skills/verify-change/SKILL.md) | run the definition-of-done checks on the current change and report the results |
| [`new-feature`](.claude/skills/new-feature/SKILL.md) | add a page, endpoint or admin screen the way the project already does it |
| [`bilingual-ui`](.claude/skills/bilingual-ui/SKILL.md) | add or change user-facing text and views in Arabic and English |
| [`sales-change`](.claude/skills/sales-change/SKILL.md) | change checkout, payments, refunds, loyalty or reports safely |
| [`release`](.claude/skills/release/SKILL.md) | prepare and run a production release (only when the owner asks) |
