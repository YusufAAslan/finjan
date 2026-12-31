---
name: release
description: Prepare and run a Finjan production release on Hostinger shared hosting, covering pre-flight checks, a backup, the deploy commands, smoke tests and rollback. Run it only when the owner explicitly asks for a release.
disable-model-invocation: true
---

# Production release (Hostinger)

A release changes the live site. Follow the steps in order and stop at the first failure.

- Every command that runs on the server needs the owner's go-ahead.
- Never type or ask for production passwords. The owner signs in to hPanel or SSH.

## What is documented and what is not

- **Documented** (in `.env.example` → "Production checklist" and `docs/queue-and-scheduler.md`):
  - the production `.env` values;
  - the post-deploy artisan commands;
  - the cron entry.
- **Not documented in the repository:** how the code reaches the server (git pull over SSH, an upload, or something else). Ask the owner. Don't guess.

## 1. Pre-flight (local)

1. `main` holds exactly what is being released, and CI is green on its last commit.
2. Run `php artisan test` and `npm run build` on a clean checkout of `main`.
3. Read every migration since the last release:

   ```bash
   git diff --stat <last-release-tag-or-commit>..main -- database/migrations
   ```

   Flag any that drop or rewrite columns or data, and confirm that each one has a working `down()`.
4. Compare `.env.example` with the last release. Every new variable needs a production value, or a deliberate empty value for features that stay off.
5. Write the release notes: what changed, migrations, new `.env` variables, and anything the staff will notice.

## 2. Backup (owner)

Take a database backup before any migration: a manual backup in hPanel, or `mysqldump`. Confirm the backup exists before you continue.

## 3. Deploy (on the server)

After the new code is in place, run from the application root:

```bash
php artisan down --retry=60          # only if the migrations are risky
npm ci && npm run build              # or upload a public/build you built locally: it is gitignored
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link             # first deploy only; harmless if the link exists
php artisan optimize                 # rebuild the config, route and view caches
php artisan up
```

- Never run `php artisan db:seed` in production. Create admins with `php artisan finjan:create-admin`.
- After any `.env` change, run `php artisan optimize` again so the cached config picks it up.
- The document root must point at `public/` only.

## 4. Smoke test (read-only)

1. Open `/` and `/menu` with `?lang=ar` and `?lang=en`: the pages load, prices show and the language switches.
2. Sign in as the owner's admin account (the owner types the password) and open `/admin` and `/admin/reports`.
3. Web push uses the queue. Run `php artisan schedule:list`, then check the Cron entry and the `jobs` and `failed_jobs` counts as `docs/queue-and-scheduler.md` shows.
4. Check `storage/logs/laravel.log` for new errors since the deploy.

## 5. Rollback

1. Put the previous code back.
2. If a migration ran, either run `php artisan migrate:rollback --step=<n>` (only when each `down()` is safe for the data written since), or restore the backup from step 2.
3. Run `php artisan optimize`, then `php artisan up`.

## Report

Tell the owner:
- the commit that was released;
- which migrations ran;
- the smoke-test results;
- anything skipped or unverified.
