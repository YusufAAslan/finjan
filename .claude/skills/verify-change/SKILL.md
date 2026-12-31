---
name: verify-change
description: Run Finjan's definition-of-done checks on the current change and report what passed, what failed and what was skipped. The checks are tests, Pint on the touched files, en/ar translation parity, the asset build, migrations and config. Use after finishing a change, before a commit or PR, or when asked to check, verify or test the work.
---

# Verify a change

Run every check from the repository root and report each one as **passed**, **failed** (with the relevant output) or **skipped** (with the reason). Never report a check as passed if you did not run it.

## 1. Scope

```bash
git status --short
git diff --name-only main...HEAD   # committed on this branch
git diff --name-only               # not committed yet
```

Use the list of changed files to decide which checks below apply.

## 2. Tests

Run the tests closest to the change first:

```bash
php artisan test --filter=<TestClassOrMethod>
```

Then run the full suite if `AGENTS.md` → Testing → Test execution strategy requires it:

```bash
php artisan test
```

Report the tests run and their results, the tests skipped on purpose, and whether the full suite is required before merging.

If business logic changed without a test, report that as a gap and don't call the change done. Testing rules are in `AGENTS.md` → Testing.

## 3. Style (touched PHP files only)

The repository is not Pint-clean, so never format files outside the change.

```bash
vendor/bin/pint --test <changed .php files>
```

If it fails, run `vendor/bin/pint <the same files>` and include the resulting diff in your report.

## 4. Translations (when text, views or `lang/` changed)

```bash
php .claude/skills/verify-change/scripts/lang-parity.php
```

The script runs two checks:
1. The `lang/en/*.php` and `lang/ar/*.php` keys match in both directions, and every `lang/en.json` key has an Arabic entry.
2. Every literal key used in `app/` and `resources/views/` resolves in both locales. Keys built at runtime, such as `'shop.status.'.$value`, are skipped, so check those by hand.

Exit code 0 means everything is in sync.

The script cannot see text that never went through `__()`. Read the changed Blade and PHP files for literal user-facing text; the `bilingual-ui` skill says where that text belongs.

## 5. Assets (when `resources/js`, `resources/scss` or views changed)

```bash
npm run build
```

## 6. Migrations

```bash
git diff --name-only --diff-filter=M main...HEAD -- database/migrations   # must print nothing
```

Every new migration has a working `down()`. If a migration drops or rewrites data, say so in the report and in the PR.

## 7. Config and secrets

- Every new `env('X')` is read in `config/*.php` only, and `X` is in `.env.example` with a safe empty default.
- The diff contains no key, token, password or real customer data:

  ```bash
  git diff main...HEAD | grep -nEi 'sk-|api[_-]?key|secret|password|token'
  ```

  Then review each hit by hand.

## 8. Docs

If the change makes a line in `AGENTS.md` or `docs/` untrue, update that line in the same change.

## Report

End with a table like this one:

| Check | Result | Notes |
|---|---|---|
| Tests | passed | 231 tests; the 3 new ones in `CouponTest` |
| Pint | passed | 4 files |
| Lang parity | skipped | no text changed |
| Build | passed | |
| Migrations | passed | 1 new, `down()` checked |
| Config | passed | |
| Docs | updated | `AGENTS.md` → Roles and access |

List anything that is not done or not verified (for example, "not checked in the browser") on its own line under the table.
