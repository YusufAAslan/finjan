# ☕ Finjan · فنجان

**Coffee-shop platform: bilingual storefront, online ordering, loyalty club, cash POS and sales analytics, in one Laravel app.**

**Live:** [finjan.cafe](https://finjan.cafe), the café's production site

[![CI](https://github.com/YusufAAslan/finjan/actions/workflows/ci.yml/badge.svg)](https://github.com/YusufAAslan/finjan/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Tests](https://img.shields.io/badge/tests-200%2B%20passing-2EA44F?style=flat-square)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)

Finjan is built for an oriental coffee house that serves traditional Syrian coffee. Customers browse the menu in Arabic or English, order online and collect loyalty points. Staff sell at the counter through a cash POS that scans the member's QR code, and the owner follows sales in real time.

![Finjan home page](docs/screenshots/home-en.png)

## Screenshots

| Sales reports (admin) | Cash POS (staff) |
|---|---|
| ![Sales reports](docs/screenshots/admin-reports.png) | ![Cash POS](docs/screenshots/admin-pos.png) |
| **Member card with rotating QR** | **Menu on mobile, Arabic RTL** |
| ![Member dashboard](docs/screenshots/member-dashboard.png) | <img src="docs/screenshots/mobile-menu-ar.png" alt="Mobile menu in Arabic" width="300"> |

More: [admin dashboard](docs/screenshots/admin-dashboard.png) · [online orders](docs/screenshots/admin-online-orders.png) · [menu](docs/screenshots/menu-en.png) · [home in Arabic](docs/screenshots/home-ar.png)

## Features

**Storefront**
- Arabic and English with full RTL layout, switchable on every page
- Menu catalog with categories, plus a printable QR code that opens the menu at the table
- Installable PWA with an offline page

**Online ordering**
- Cart, checkout, saved addresses and coupons
- Order tracking for members; staff move orders through their statuses (advance, complete, cancel)

**Coffee Club (loyalty)**
- Member card with points balance and tier
- QR code that refreshes automatically; the cashier scans it to add points
- Rewards catalogue and a full points history; staff add or deduct points by hand (there is no self-service redemption)

**Point of sale and back office**
- Cash checkout with change calculation, discounts and member lookup
- Refunds: a full refund reverses loyalty points, a partial refund does not
- Product, member, staff and coupon management with role-based access (admin, staff, member)

**Analytics**
- Gross and net sales, discounts, refunds, average order and sales over time, filtered by period
- Excel export per report (for example sales by employee)

**Engagement**
- Web push notifications (VAPID): loyalty events and admin campaigns

**AI menu assistant ("Ask Finjan")**
- Customers ask in Arabic, Turkish or English ("something strong without milk?") and get a short answer with up to three dishes from the live menu
- Runs on Groq's OpenAI-compatible API using free-tier models; add `GROQ_API_KEY` to enable answers ([how it works](docs/ai-menu-assistant.md))

## Engineering highlights

- **200+ automated tests and 1,000+ assertions**, covering checkout, refunds, reports, authorization (IDOR) and push. They run on every pull request in GitHub Actions.
- **Domain folders instead of fat controllers:** `app/Sales`, `app/Shop`, `app/Reports`, `app/Push`. Controllers stay thin.
- **Money safety:** multi-step payment operations run inside database transactions; every net/gross/refund figure comes from one `SalesAmounts` class, so reports and receipts cannot disagree.
- **Security:** route-model bindings scoped against IDOR, privileged user fields excluded from mass assignment, and rate limits on login, checkout, coupon, QR-scan and push-send routes.
- **LLM integration built like production code:**
  - The model sees only the active menu, answers in a fixed JSON schema, and every product it recommends is checked against the database.
  - Rate limits and a timeout keep cost down, and failures return one generic message.
  - Every path is tested offline with a mocked transport.
- **AI-agent ready:** [`AGENTS.md`](AGENTS.md) and [`docs/architecture.md`](docs/architecture.md) give coding agents (Claude Code, Cursor, Codex) the commands, the structure and the business rules they must not break. Project skills in [`.claude/skills/`](.claude/skills) add step-by-step playbooks for verification, new features, bilingual UI, sales changes and releases.

## Tech stack

| Layer | Technology |
|---|---|
| Back end | PHP 8.4, Laravel 13 |
| Database | MySQL (production), SQLite in-memory (tests) |
| Front end | Blade, Bootstrap 5, jQuery, SCSS, Vite |
| Integrations | Web Push (`minishlink/web-push`), QR codes (`simplesoftwareio/simple-qrcode`), Excel (`phpoffice/phpspreadsheet`) |
| Quality | PHPUnit 12, GitHub Actions CI |

## Getting started

Requirements: PHP 8.4, Composer, Node 22, MySQL.

```bash
git clone https://github.com/YusufAAslan/finjan.git
cd finjan
cp .env.example .env            # set your DB_* values
composer install
php artisan key:generate
php artisan migrate --seed      # menu, rewards and local demo accounts
npm install
npm run build
php artisan serve
```

Demo admin, staff and member accounts are created by `database/seeders/UserSeeder.php` outside production.
Web push needs VAPID keys: see [`docs/web-push.md`](docs/web-push.md). The queue and scheduler run from cron: see [`docs/queue-and-scheduler.md`](docs/queue-and-scheduler.md).

## Running tests

```bash
php artisan test
```

The suite uses in-memory SQLite (`phpunit.xml`), so it needs no database setup.

## Documentation

- [`AGENTS.md`](AGENTS.md): contributor and AI-agent rules (commands, business rules, testing, definition of done) and the playbooks in [`.claude/skills/`](.claude/skills)
- [`docs/architecture.md`](docs/architecture.md): layers, request lifecycle, sales and payment flow, security model, technical debt
- [`docs/sales-testing.md`](docs/sales-testing.md): sales seed data, test accounts and expected report totals
- [`docs/web-push.md`](docs/web-push.md): push notification setup
- [`docs/ai-menu-assistant.md`](docs/ai-menu-assistant.md): the AI menu assistant (design, safety, cost, tests)
- [`docs/cup-reading.md`](docs/cup-reading.md): "The Cup's Secret" photo readings (cost limit, safety, tests)
- [`docs/queue-and-scheduler.md`](docs/queue-and-scheduler.md): background work without a long-running worker

## Roadmap

- **Voice ordering:** a voice agent (ElevenLabs) that builds the cart through the same checkout services
- **WhatsApp order notifications**
- **Card payments** next to cash (the `payments` table already supports more methods), fuller inventory tracking (stock counts currently apply to online orders only) and item-level refunds

## Author

**Yusuf Aslan**: full-stack engineer (Laravel, PHP, PostgreSQL/MySQL) working with AI coding agents.
[LinkedIn](https://www.linkedin.com/in/yusuf-aslan-791086282/) · [GitHub](https://github.com/YusufAAslan)
