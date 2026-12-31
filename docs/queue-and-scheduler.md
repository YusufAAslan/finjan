# Queue & Scheduler (shared hosting)

Finjan runs on Hostinger shared hosting, which has no process supervisor for a permanent
`queue:work` daemon. Queued jobs are therefore processed by a **short-lived worker started by
the Laravel scheduler**, which Cron triggers once per minute.

> **Application (verified in the code):** web push dispatches queued jobs, so this setup is needed
> wherever push is configured (all three `WEBPUSH_VAPID_*` values set).
>
> **Production (not inspected):** its `QUEUE_CONNECTION`, Cron entry and VAPID values are unknown.
> Check them before relying on push. `.env.example` uses `sync`; with no `QUEUE_CONNECTION` at
> all, `config/queue.php` falls back to `database`.

---

## What dispatches jobs

| Job (`app/Push/`) | Dispatched by | Connection |
|---|---|---|
| `SendPushNotification` (one per device) | `PushNotifier::notifyMember()`, for loyalty-points changes and online-order status changes | `QUEUE_CONNECTION` |
| `SendPushNotification` (campaign fan-out) | `SendPushCampaign` | always `database` |
| `SendPushCampaign` | `Admin\PushCampaignController::send()` | always `database` |

What this means for the settings:

- **Campaigns need the Cron worker even under `sync`.** Without it they stay `queued` and nothing is sent.
- **Under `sync`, loyalty and order notifications are delivered inside the web request**, after the
  transaction commits. A temporary failure is reported and not retried, and the member's remaining
  devices are skipped. The points or order change itself is not affected.

---

## Components

| Piece | Location | Role |
|---|---|---|
| Database queue connection | `config/queue.php` → `connections.database` | Stores jobs in `jobs`; `retry_after = 90` (`DB_QUEUE_RETRY_AFTER`) |
| After-commit dispatch | `config/queue.php` → `sync.after_commit`, `database.after_commit` = `true` | A job dispatched inside `DB::transaction()` is queued only after the outermost commit, and discarded on rollback |
| Failed jobs | `config/queue.php` → `failed` (`database-uuids`) | Exhausted jobs are written to `failed_jobs` |
| Scheduled worker | `routes/console.php` | `queue:work database --stop-when-empty --max-time=50 --timeout=30 --tries=3 --backoff=10`, `everyMinute()`, `withoutOverlapping(5)` |
| Overlap lock | Default cache store (`CACHE_STORE=file` in production) | Prevents two workers from running at once on the single server |
| Tables | `0001_01_01_000002_create_jobs_table.php`, `0001_01_01_000001_create_cache_table.php` | `jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks` |

## Worker parameters and invariants

| Option | Value | Why |
|---|---|---|
| `--stop-when-empty` | on | Worker exits as soon as no job is available; no idle process stays alive |
| `--max-time` | 50 s | No new job is started after 50 s, so a run normally ends before the next Cron tick |
| `--timeout` | 30 s | A single job is killed after 30 s (enforced via `pcntl`, available in production) |
| `--tries` | 3 | Default attempts before a job is moved to `failed_jobs` (a job class may override: `SendPushCampaign` uses 1, so a re-run cannot duplicate deliveries) |
| `--backoff` | 10 s | Delay before retrying a failed attempt; delayed jobs are picked up by a later run |
| `withoutOverlapping(5)` | 5 min lock | Skips the run if the previous worker is still active. The framework default (1440 min) would block the queue for a day if the host killed a worker |

These invariants are asserted in `tests/Feature/Queue/QueueWorkerScheduleTest.php`:

1. `--timeout` (30) < `retry_after` (90): a running job is never handed to a second worker.
2. `--max-time` + `--timeout` (80 s) < lock expiry (300 s): the lock outlives the longest possible run.
3. `--max-time` < 60 s.

**Rules for future jobs**

- Any job-level `$timeout` must also stay below `retry_after`.
- Every outbound HTTP call made by a job must set explicit connect and total timeouts that fit inside
  the job timeout (e.g. connect ≤ 5 s, total ≤ 10 s per request). Batch work so one job stays well under 30 s.
- Jobs that react to data written in a transaction rely on `after_commit`; do not set
  `$afterCommit = false` on them.
- Do not lower `DB_QUEUE_RETRY_AFTER` below the worker timeout.

## Production setup

Requirements for a production site with web push. Whether any step has already been applied has not
been checked. Note also that `routes/console.php` schedules `shop:prune-carts` daily, which needs
the same Cron entry.

1. Deploy the code, then rebuild caches as usual: `php artisan optimize`.
2. In production `.env` set `QUEUE_CONNECTION=database` (keep `CACHE_STORE=file`), then run `php artisan optimize` again so the cached config picks it up.
3. Confirm the schedule: `php artisan schedule:list` shows the `queue:work database …` entry.
4. hPanel → Advanced → Cron Jobs → **Custom**, interval **Once Per Minute (`* * * * *`)**, command:

   ```bash
   /usr/bin/php /home/<hosting-user>/domains/finjan.cafe/public_html/artisan schedule:run >> /dev/null 2>&1
   ```

   `/usr/bin/php` is the PHP 8.4 CLI verified in production. It follows the PHP version selected in
   hPanel, so keep the site on PHP 8.4 or newer.

5. Verify within two minutes (read-only):

   ```bash
   php artisan tinker --execute='echo "pending=", DB::table("jobs")->count(), " failed=", DB::table("failed_jobs")->count(), " oldest_age_s=", ($t = DB::table("jobs")->min("available_at")) ? time() - $t : 0, PHP_EOL;'
   ```

Workers live at most ~80 s, so new code is picked up within a minute of deployment; `queue:restart` is not required.

### Rollback

1. Delete the Cron entry in hPanel.
2. Set `QUEUE_CONNECTION=sync` in `.env`, then `php artisan optimize`.
3. Any jobs still in `jobs` can be drained manually:
   `php artisan queue:work database --stop-when-empty --max-time=50 --timeout=30 --tries=3`.

## Monitoring

| Signal | Check | Action |
|---|---|---|
| Stalled queue | `oldest_age_s` above 300 | Check the Cron entry exists and runs; inspect `storage/logs/laravel.log` |
| Failed jobs | `failed` above 0 | `php artisan queue:failed`; retry with `queue:retry <uuid>` after fixing the cause |
| Exceptions | `storage/logs/laravel.log` | Worker exceptions are reported there |

Never use `queue:flush` casually: it deletes **all** failed jobs.

## What has and has not been verified

The production entry below was recorded when the queue was first built. It has not been re-checked,
and it does not describe the current production settings.

- **Locally (automated tests):** schedule definition, the invariants above, after-commit and rollback
  behaviour on `database` and `sync`, and that a worker drains the queue and records an exhausted job
  in `failed_jobs`.
- **Production (one-off manual test, Phase 1):** a Cron-started `queue:work database` processed
  10 jobs exactly once and moved a failing job to `failed_jobs` after 3 attempts; production was restored afterwards.
- **Not verified:** long-term reliability under Hostinger load (process kills, Cron delays). Monitor the
  signals above after rollout.
