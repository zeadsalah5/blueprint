# Phase 01 — Foundation

> **الأساس** — تثبيت Laravel والحزم، وتقسيم الموديولات، ولوحات التحكم التلاتة، والصلاحيات، والفحص التلقائي.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 00.

**References:** `docs/blueprint.md` sections 3 and 4.

## Task

The folder already contains CLAUDE.md, docs/ and resources/css/tokens.css. Create the Laravel app in a temporary folder and move it in without overwriting those files.

1. Fresh Laravel 13 app, PostgreSQL + Redis, app timezone UTC, locale `ar`, fallback `en`.
2. Install internachi/modular and create empty modules: core, identity, catalog, content, seo, portfolio, pricing, crm, sales, projects, aftercare, notifications, analytics, ai.
3. Install and configure: Filament 5, spatie permission / medialibrary / translatable / settings / activitylog / data / backup, Laravel Pennant, Horizon, Pest 4, Larastan (level 8), Pint, Rector.
4. identity module: `users` (staff) and `customers` as separate authenticatables with separate guards. Roles: super_admin, admin, seo_manager, content_editor, sales_manager, sales_agent, project_manager, site_supervisor, finance. Policies enforced server-side (Filament Shield).
5. Three Filament panels: `/admin` (users guard), `/portal` (customers guard, empty for now), `/field` (site_supervisor role, empty for now). Arabic + RTL in all panels. Admin theme uses the colours and the admin type scale from `resources/css/tokens.css`.
6. Base building blocks: `HasUlid` trait (ulid column used as route key), `Money` value object (integer piasters), base `Action` convention, domain event base class.
7. composer scripts `test`, `analyse`, `format`. GitHub Actions workflow running all three on every push and PR.
8. Seeder for one super admin from `.env` values (never hard-coded credentials).

## Acceptance criteria

- [ ] Laravel 13 runs locally on PostgreSQL and Redis
- [ ] 14 empty modules exist under app-modules/
- [ ] /admin, /portal and /field load in Arabic RTL with the brand colours
- [ ] A sales_agent user cannot open the users screen (Pest policy test)
- [ ] Money and HasUlid have unit tests
- [ ] GitHub Actions is green

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-01: foundation`
