# Web Push

Standard Web Push (RFC 8030 / 8291 / 8292) with VAPID, using `minishlink/web-push`.
No Firebase. Recipients: active members only.

> Implemented: subscriptions, opt-in UI, service worker, queued sender, automatic loyalty and
> online-order notifications, and admin campaigns. Production configuration has not been inspected.
> Queued jobs, the worker and Cron are described in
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

## Endpoints

`App\Http\Controllers\Member\PushSubscriptionController`, inside the member route group
(`auth`, `member`, `verified`, plus the global active-account check), `throttle:20,1`.
Session + CSRF (`X-CSRF-TOKEN`) like the rest of the web routes; JSON in and out.

| Route | Body | Result |
|---|---|---|
| `POST /member/push-subscriptions` (`member.push-subscriptions.store`) | `PushSubscription.toJSON()`: `endpoint` (https, ≤ 2048), `keys.p256dh`, `keys.auth` (base64url, ≤ 255), optional `contentEncoding` (`aes128gcm`/`aesgcm`) | `201` new, `200` updated or moved from another account; `{ "message" }` |
| `DELETE /member/push-subscriptions` (`member.push-subscriptions.destroy`) | `endpoint` | Always `204`; only the current member's row is deleted |

Guests get `401`; staff, admins, unverified and inactive accounts get `403`; invalid bodies `422`.

Consent and status copy for the UI: `lang/en/push.php`, `lang/ar/push.php` (`push.consent.*`,
`push.status.*`). The browser permission prompt must only follow a click on `push.consent.enable`.

## Frontend

- `resources/views/components/push-optin.blade.php` (`<x-push-optin />`, member dashboard): rendered
  only for members when `WEBPUSH_VAPID_PUBLIC_KEY` is set. Carries the public key, the endpoint
  URLs and the SHA-256 hashes of the member's own subscriptions.
- `resources/js/push-notifications.js` (loaded from `app.js`):
  - the permission prompt is requested only from the **Turn on notifications** click;
  - `denied` shows the browser-settings hint and never prompts again;
  - unsupported browsers (and iOS outside an installed Home Screen app) see the unsupported hint;
  - **Not now** hides the card for 14 days (`localStorage`);
  - a browser subscription whose hash is not one of the member's rows (e.g. left by another account
    on a shared device) is unsubscribed locally, never moved to the current member without a click;
  - member logout forms (`data-push-logout`) delete this browser's row and unsubscribe before
    submitting; logout is never delayed by more than 1.5 s.
- Works only in production builds (`npm run build`), because `public/sw.js` is registered only
  when `import.meta.env.PROD`. `localhost` counts as a secure context; any other host needs HTTPS.

### Service worker (`public/sw.js`)

`push` shows a notification from a JSON payload; `notificationclick` focuses or opens the target.
Payload contract for the sending phase:

| Field | Required | Notes |
|---|---|---|
| `title` | yes | Falls back to `Finjan` |
| `body` | no | Plain text |
| `url` | no | Same-origin path only; anything else opens `/member` |
| `tag` | no | Replaces an earlier notification with the same tag |
| `lang` / `dir` | no | `ar`/`en`, `rtl`/`ltr` |

Icons: `icon` is the full-colour `/icons/icon-192.png`; `badge` is `/icons/badge-96.png`, a white
logo on transparency, because Android renders the badge from its alpha channel only (an opaque image
shows as a white square). Regenerate it from `icon-512.png` if the logo changes.
Every notification also carries `image: /images/brand/push-banner.jpg`, a 1024×512 brand banner
(logo, name and tagline). Android Chrome and Chrome/Edge on Windows show it when the notification is
expanded; Firefox and iOS ignore it.

`pushsubscriptionchange` is not handled (a worker request has no CSRF token). Expired subscriptions
are pruned when the push service rejects them, and the member can turn notifications on again.

### Manual QA (per browser: Chrome, Edge, Firefox, Android Chrome, installed iOS PWA)

1. Card visible on `/member`; no permission prompt until **Turn on notifications** is clicked.
2. Allow: card shows "on", one row in `push_subscriptions` for this member.
3. Block in the prompt: card shows the blocked hint; reloading never prompts again.
4. **Turn off**: row deleted, card back to the opt-in text.
5. Logout with notifications on: row deleted.
6. Log in as member B on the same browser after member A turned notifications on: B sees the
   opt-in text, not "on".
7. DevTools → Application → Service workers → **Push** with
   `{"title":"Test","url":"/member/points"}` shows a notification; clicking opens `/member/points`.
   A payload `url` on another domain opens `/member` instead.
8. Offline page and cached assets still work (no regression).

## Sending

```php
app(App\Push\PushNotifier::class)->notifyMember($member, new App\Push\PushMessage(
    title: __('...', locale: $locale), body: '...', url: '/member/points', tag: 'points-123', lang: $locale,
));
```

- `PushNotifier::notifyMember()` returns `0` and queues nothing unless all three VAPID values are set
  and the user is an active member. Otherwise it queues one `App\Push\SendPushNotification` job
  **per subscription**, so a retry never repeats a delivery that already succeeded. Called inside a
  DB transaction, jobs are queued only after commit (`after_commit`).
- The job (tries 3, backoff 10 s; worker settings in `queue-and-scheduler.md`):

| Push service answer | Action |
|---|---|
| 2xx | `last_used_at` updated |
| 404 / 410 | Subscription deleted (expired / unsubscribed) |
| 429, 5xx, network error | Exception → retried, then `failed_jobs` |
| Other 4xx (400, 403, 413) | Logged, not retried, row kept (a bad VAPID config must not wipe all rows) |
| Endpoint not https or host not in `services.webpush.allowed_hosts` | Deleted without sending |

- Skipped silently when the subscription is gone or the owner is no longer an active member.
- HTTP client: Guzzle, 10 s timeout, 5 s connect timeout, redirects disabled. TTL 24 h, urgency normal.
- Logs and exception messages contain only subscription id, push-service host and status, never the
  endpoint, keys or payload.
- Allowed hosts (exact or subdomain): `fcm.googleapis.com` (Chrome, Android, Samsung, Opera),
  `push.services.mozilla.com` (Firefox), `notify.windows.com` (Edge), `push.apple.com` (Safari/iOS).
- Loyalty and order events already call this. Production should use `QUEUE_CONNECTION=database` with
  the scheduler Cron; with `sync` the delivery runs inside the web request (see
  [`queue-and-scheduler.md`](queue-and-scheduler.md)).

## Automatic loyalty notifications

`App\Push\LoyaltyPushNotifications`, called right after the points-history row is created:

| Event | Trigger | Text keys |
|---|---|---|
| Points earned after a purchase | `LoyaltyPointsService::awardForCompletedOrder()` | `push.events.earned` |
| Admin adjustment | `Admin\MemberController::adjustPoints()` | `push.events.added` / `push.events.deducted` |
| Reversal after a full refund | `LoyaltyPointsService::reverseForRefundedOrder()` (from `PaymentRefundService`) | `push.events.reversed` |

- Runs via `DB::afterCommit()`: a rolled-back transaction sends nothing. Errors are caught and
  reported (`rescue`), so a push problem never undoes or blocks a points change.
- One notification per history row: the triggers are already idempotent (an order is awarded or
  reversed once), and every delivery carries `tag: points-{history id}`, so a repeated delivery
  replaces the notification on the device instead of stacking.
- Language: each subscription stores the UI language it was created in (`push_subscriptions.locale`,
  migration `2026_10_11_000001`). Text is rendered per device language, falling back to `APP_LOCALE`.
- Clicking any loyalty notification opens `/member/points`. Admin free-text descriptions are not sent.

## Online-order notifications

`App\Shop\OrderPushNotifications`, called by `OrderWorkflow` when a status changes. It tells the
customer when the order is confirmed, ready (pickup only), out for delivery, or cancelled by staff
(text keys `push.events.order_*`). Like the loyalty messages it runs after commit and never blocks
the order. Clicking one opens `/member/orders/{id}`.

## Admin campaigns

Admin only (`admin` middleware; staff get 403). Sidebar: **Notifications** → `/admin/push-campaigns`.
Table `push_campaigns` (migration `2026_10_11_000002`), model `App\Models\PushCampaign`.

1. **Draft:** title and message in Arabic and English (80 / 240 characters) and an optional
   same-origin link (`/menu`; external, protocol-relative and backslash URLs are rejected).
2. **Review:** the preview shows both languages and the audience: active members with at least one
   subscription, and their device count.
3. **Send:** requires the confirmation checkbox. The form carries the previewed device count; if the
   audience changed, sending is refused and the admin must review again. `draft → queued` is a single
   conditional `UPDATE`, so double submits or two admins can never queue a campaign twice.
4. **Fan-out:** `App\Push\SendPushCampaign` (always the `database` connection, never inside the web
   request; `tries = 1`, because a re-run would duplicate deliveries) queues one
   `SendPushNotification` per device in the device's language with `tag: campaign-{id}`, then marks the
   campaign `sent` with `recipients_count`. A failed fan-out is marked `failed`.

Only drafts can be deleted. Delivery speed is bounded by the Cron worker (`--max-time=50` per
minute); see `queue-and-scheduler.md`.