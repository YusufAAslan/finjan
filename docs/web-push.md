# Web Push

Standard Web Push (RFC 8030 / 8291 / 8292) with VAPID, using `minishlink/web-push`.
No Firebase. Recipients: active members only.

> Status (Phase 3): library, configuration and subscription storage only. No routes, UI,
> service-worker handlers or sending yet. Queue processing is described in
> [`queue-and-scheduler.md`](queue-and-scheduler.md).

---

## Configuration

`config/services.php` → `webpush.vapid`:

| Key | Env | Notes |
|---|---|---|
| `subject` | `WEBPUSH_VAPID_SUBJECT` | `mailto:` address or `https:` URL (e.g. `https://finjan.cafe`) |
| `public_key` | `WEBPUSH_VAPID_PUBLIC_KEY` | Safe to expose to browsers (`applicationServerKey`) |
| `private_key` | `WEBPUSH_VAPID_PRIVATE_KEY` | **Server only.** Never commit, log, or send to the frontend |

`.env.example` contains empty placeholders only.

### Generating a key pair

Generate **one pair per environment** (local, production) and store it only in that
environment's `.env`. Changing the pair later invalidates every existing browser subscription.

Linux / production (PHP 8.4 CLI, P-256 verified in Phase 1):

```bash
php -r "require 'vendor/autoload.php'; foreach (Minishlink\WebPush\VAPID::createVapidKeys() as \$k => \$v) echo \$k, '=', \$v, PHP_EOL;"
```

Copy `publicKey` into `WEBPUSH_VAPID_PUBLIC_KEY` and `privateKey` into `WEBPUSH_VAPID_PRIVATE_KEY`,
then run `php artisan optimize` if config is cached. Do not paste the output anywhere else.

Windows (local): PHP's OpenSSL may fail with *"Unable to create the key"* when no
`openssl.cnf` is configured. Either point `OPENSSL_CONF` at an existing `openssl.cnf` for that
command, or generate the local pair with Node: `npx web-push generate-vapid-keys`.

## Data model

Table `push_subscriptions` (`2026_10_11_000000_create_push_subscriptions_table.php`),
model `App\Models\PushSubscription`, relation `User::pushSubscriptions()`.

| Column | Purpose |
|---|---|
| `user_id` | Owner; FK → `users`, cascade delete. Not mass-assignable — assign explicitly |
| `endpoint` | Push service URL from the browser (`text`) |
| `endpoint_hash` | `sha256(endpoint)`, **unique**; set automatically when `endpoint` is assigned. One row per browser, so an account switch reassigns the row instead of duplicating it |
| `public_key`, `auth_token` | Browser `p256dh` / `auth` keys, `encrypted` casts, hidden from serialization |
| `content_encoding` | Default `aes128gcm` |
| `user_agent` | Optional, to let members recognise devices |
| `last_used_at` | Last successful delivery (set by the sending phase) |

Notes:

- Encrypted columns depend on `APP_KEY`. Rotating `APP_KEY` makes existing subscriptions
  unreadable; affected browsers must subscribe again.
- No separate consent/preferences table: an existing subscription is the member's opt-in,
  and removing it is the opt-out.
