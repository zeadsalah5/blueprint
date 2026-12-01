# Phase 01 — Foundation

> **الأساس** — تثبيت Laravel والحزم، وتقسيم الموديولات، ولوحات التحكم التلاتة، والصلاحيات، والفحص التلقائي.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 00.

**References:** `docs/blueprint.md` sections 3 and 4.

## Task

The folder already contains CLAUDE.md, docs/ and resources/css/tokens.css. Create the Laravel app in a temporary folder and move it in without overwriting those files.

1. Fresh Laravel 13 app on **MySQL** (ADR 18), app timezone UTC, locale `ar`, fallback `en`, charset `utf8mb4` / `utf8mb4_unicode_ci`. Cache, session and queue drivers are all `database` (ADR 19) — there is no Redis.
2. Install internachi/modular and create empty modules: core, identity, catalog, content, seo, portfolio, pricing, crm, sales, projects, aftercare, notifications, analytics, ai.
3. Install and configure: Filament 5, spatie permission / medialibrary / translatable / settings / activitylog / data, Laravel Pennant, Pest 4, Larastan (level 8), Pint, Rector. **Not** Horizon, **not** spatie/laravel-backup, **not** predis — see ADR 19, 20 and 23. Check every package for `proc_open` use before adding it.
4. identity module: `users` (staff) and `customers` as separate authenticatables with separate guards. Roles: super_admin, admin, seo_manager, content_editor, sales_manager, sales_agent, project_manager, site_supervisor, finance. Policies enforced server-side (Filament Shield).
5. Three Filament panels: `/admin` (users guard), `/portal` (customers guard, empty for now), `/field` (site_supervisor role, empty for now). Arabic + RTL in all panels. Admin theme uses the colours and the admin type scale from `resources/css/tokens.css`.
6. Base building blocks in the `core` module: `HasUlid` trait (ulid column used as route key), `Money` value object (integer piasters), base `Action` convention, domain event base class.
6b. The portability contracts from ADR 24, each with the shared-hosting driver bound in a service provider: `PdfRenderer`, `SearchEngine`, `RealtimeChannel`, `BackupStore`. Interfaces and bindings only in this phase; the real drivers arrive in the phase that needs them.
7. composer scripts `test`, `analyse`, `format`. GitHub Actions workflow running all three on every push and PR.
8. Seeder for one super admin from `.env` values (never hard-coded credentials).

## Acceptance criteria

- [x] Laravel 13 runs locally on MySQL with database cache/session/queue drivers
- [x] The four portability contracts exist and resolve from the container
- [x] 14 empty modules exist under app-modules/
- [x] /admin, /portal and /field load in Arabic RTL with the brand colours
- [x] A sales_agent user cannot open the users screen (Pest policy test)
- [x] Money and HasUlid have unit tests
- [x] GitHub Actions is green

## Notes — 2026-12-01

Phase 01 is complete. Phase 02 has **not** been started.

The repository is public at github.com/zeadsalah5/blueprint on branch `main`, and
CI is green on Linux + PHP 8.4 + MySQL 8 — a different OS and a different database
server from local Windows + MariaDB 10.4, which is the portability check ADR 25
exists for.

### Verified by running it

| Check | Result |
| --- | --- |
| `vendor/bin/pest` | 43 passed, 74 assertions, on MySQL |
| `vendor/bin/phpstan analyse` | 0 errors at level 8 |
| `vendor/bin/pint --test` | passed |
| `/admin`, `/portal`, `/field` | render `dir="rtl"`, `lang="ar"`, primary `#354A40`, light theme |

### Decisions taken while building

- **Modules namespace is `Finishing`**, not the default `Modules`, so a module can
  later be extracted as its own package (`finishing/catalog` and so on).
- **`User` moved out of `app/Models` into the identity module.** Modules own their
  models; `config/auth.php` points at `Finishing\Identity\Models\User`.
- **Tests run against MySQL, not sqlite.** ADR 25 only means something if a
  MariaDB/MySQL difference fails here rather than in production. `phpunit.xml`
  points at `finishing_test`.
- **Panels are forced to light mode.** The design kit has no dark variants and
  `tokens.css` defines no dark palette, so following the OS preference would
  render a theme that was never designed.
- **`BrandPalette`** in the core module mirrors `tokens.css` for the PHP side,
  since Filament needs its ramps as arrays. Change both in the same commit.
- `Filament::getPanels()['admin']` is used in tests instead of `getPanel('admin')`,
  which is typed nullable.

### The bug CI caught

The first CI run failed at `composer install`. The Laravel scaffold had been merged
in with `robocopy /XF .gitignore` to protect the starter kit's root `.gitignore`,
but `/XF` excludes by filename **anywhere in the tree**, so it also skipped the 13
nested `.gitignore` files Laravel ships to keep `bootstrap/cache`, `storage/app`,
`storage/framework/*` and `storage/logs` present in git.

Locally everything passed, because robocopy had still created the directories on
disk. They were only missing in a fresh clone, where `artisan package:discover`
then had nowhere to write. Fixed in `f613e0c`.

Worth remembering: this is a "works on my machine" bug that only a clean
environment can find. Treat "tests pass locally" as weaker evidence than CI.

### Open

1. The repository is **public**. The owner chose this deliberately after being told
   that `docs/blueprint.md` and `docs/decisions.md` describe the business plan and
   the server's configuration.
2. The super admin does not exist yet: `ADMIN_EMAIL` and `ADMIN_PASSWORD` are empty
   in `.env`, and the seeder aborts by design rather than inventing a password.
3. Filament Shield is installed but its permissions have not been generated; that
   belongs with the first real resources in phase 02.
4. PostgreSQL 17 is still installed on E: and now unused after ADR 18. It can be
   removed to reclaim about 1 GB.

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-01: foundation`
