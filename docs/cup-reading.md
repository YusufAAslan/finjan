# "The Cup's Secret" (سر الفنجان): photo readings

A verified member photographs a finished coffee cup and gets a short, playful reading in Arabic and English, one menu suggestion and a picture to share. It is entertainment only, and the page says so.

## Turning it on

```dotenv
HOSTINGER_AI_KEY=
HOSTINGER_AI_MODEL=gpt-6-luna     # or claude-haiku-5.5, about four times the cost in trials
CUP_READING_CREDIT_LIMIT=50       # total credits ever spent, not per month
```

Run `php artisan migrate --force` first, then `php artisan optimize` after changing `.env`. With an empty key or an unknown model, the page answers 404 and its links are hidden.

## How it works

| Piece | Role |
|---|---|
| `app/AI/CupReader.php` | Limits, idempotency, photo clean-up, instructions and answer checks |
| `app/AI/HostingerVisionModel.php` | The only class that calls Hostinger AI Router; holds the model allowlist and prices |
| `cup_readings` table | One row per request: status, credits and the answer. The photo is never stored |
| `resources/views/cup-reading.blade.php`, `resources/js/cup-reading.js` | Page, photo shrinking, waiting animation and share card; strings in `lang/{ar,en}/cup.php` |

After a successful request the page reloads and Blade renders the member's latest reading. If it is from an earlier day, today's form is shown below it.

## Cost and abuse limits

- **Credit limit.** Each request first reserves its highest possible cost under a lock, then records the real one. A request that could pass the limit is refused, so the feature stops slightly below it. To continue, raise `CUP_READING_CREDIT_LIMIT`. Never delete rows from `cup_readings`: they are the spending record, and they stay when a member is deleted.
- **Prices** are a copy of hPanel → AI Router → Models. Update `PRICES` when Hostinger changes them. Set a daily cap on the API key and keep Auto-refill off as a second barrier.
- **Failures.** A 4xx from Hostinger releases the reservation. Timeouts, 5xx and unusable answers keep it, because they may have been charged.
- **Members.** Verified members only, one reading and at most three paid attempts a day, and five requests a minute, counted apart from other routes. A reading belongs to the day it finished.
- **Idempotency.** Repeating a request with the same `idempotency_key`, or sending a second photo after today's reading, returns the saved row without calling the model. A retry after midnight returns the earlier reading and leaves today's available. A request abandoned for two minutes counts as failed.
- **Uploads.** JPEG, PNG or WebP, up to 4 MB and 2048 px. The server re-encodes every photo, which removes its metadata, before sending it.
- **Prompt injection.** Text in the photo is treated as decoration, the output is escaped, and the suggestion must match an available product.

## Tests

`php artisan test --filter=CupReadingTest` uses `Http::fake()` and never calls the network.
