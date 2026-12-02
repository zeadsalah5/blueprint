# Architecture decisions (ADR log)

| # | Date | Decision | Why |
| --- | --- | --- | --- |
| 1 | 2026-12-01 | Laravel 13 + Filament 5 + PostgreSQL modular monolith | Long-term platform, pgvector for AI search |
| 2 | 2026-12-01 | Arabic at root, English under /en/ | Primary market is Arabic; no redirect on the homepage |
| 3 | 2026-12-01 | "Architectural Modern" design kit is the UI source of truth | Approved design, see docs/design/README.md |
| 4 | 2026-12-01 | Local dev: PHP + nginx from Laravel Herd on the host; PostgreSQL 17 and Redis in Docker (`docker-compose.yml`) | pgvector has no one-click Windows installer, and Herd's managed database services are a paid tier. The official `pgvector/pgvector:pg17` image guarantees the extension and keeps local storage engines identical to production. |
| 5 | 2026-12-01 | Postgres extensions (`vector`, `pg_trgm`, `unaccent`) enabled by a container init script, not a migration | Keeps `CREATE EXTENSION` (a superuser operation) out of app migrations; production enables them once at provisioning. Revisit if a managed Postgres forbids init scripts. |

| 16 | 2026-12-01 | **Supersedes ADR 4 and 5.** Local development runs **native PostgreSQL 17 installed on `E:`** (not Docker), **Redis via Memurai Developer**, and **defers `pgvector` to phase 14** | Docker Desktop cannot be installed on this machine: C: has 0.28 GB free of 97 GB and the installer needs 575 MiB just to extract, and WSL2 is not set up. PHP 8.4.26 already exists at `C:\Users\BTC\php84`, so Herd is not needed either. `pgvector` is first used in phase 14, so deferring it blocks nothing now. Production still targets PostgreSQL 17 + pgvector as CLAUDE.md states; `docker-compose.yml` is kept as the reference for that setup and for any machine with the disk space. |

| 17 | 2026-12-01 | `areas` has **no "المدن الجديدة" node**. التجمع الخامس, مدينتي and الرحاب nest **under القاهرة الجديدة**; الشروق, العبور, العاصمة الإدارية and المستقبل سيتي sit directly under القاهرة as cities | "المدن الجديدة" is not a governorate, so it broke the governorate > city > district tree. التجمع الخامس / مدينتي / الرحاب are inside القاهرة الجديدة administratively and in how people refer to them. The remaining new cities are standalone, so they become cities. Grouping follows how customers search, not administrative boundaries: العبور is really in القليوبية and the العاصمة الإدارية has its own authority. Revisit only when a branch needs real administrative scoping. |

## Catalog — 2026-12-02

| # | Date | Decision | Why |
| --- | --- | --- | --- |
| 26 | 2026-12-02 | **One shared `slug` column per model, not one per locale.** Arabic and English share the path: `/areas/maadi` and `/en/areas/maadi` | The blueprint already requires Latin-letter slugs, so a second slug would only ever be another Latin string. One column takes a real database unique index, which a JSON translatable slug cannot have on MySQL or MariaDB, and it keeps the phase 04 redirect manager to one row per change. Supersedes "slug per locale" in `docs/phases/02-catalog.md` and `docs/design/README.md`. |
| 27 | 2026-12-02 | The `areas` tree is a plain `parent_id` self-reference — no nested set, no recursive-CTE package | Three levels and tens of rows. PHP-side recursion over an eager-loaded collection costs less than nested-set write amplification, and it uses no vendor-specific SQL, which ADR 25 forbids. Revisit only if the tree reaches thousands of nodes. |
| 28 | 2026-12-02 | Translatable fields use hand-built Filament `Tabs`, one per locale, with fields named `name.ar` / `name.en` | `filament/spatie-laravel-translatable-plugin` has no Filament 5 release; the newest is v3.3.60 for Filament 3. Dot-notation field names bind straight to the JSON casts, so the UI works today instead of waiting on an upstream release. |
| 29 | 2026-12-02 | **Extends ADR 10:** 22 seeded areas across **three** governorates — القاهرة, الجيزة and **مطروح** — every one `is_active = false` | The owner supplied seven more areas (بدر, حدائق الأهرام, الهرم, العجوزة, فيصل, المقطم, الساحل الشمالي). الساحل الشمالي is in مطروح, three hours from Cairo, so forcing it under القاهرة would have made the tree lie about geography. التجمع الخامس keeps the `fifth-settlement` slug. |
| 30 | 2026-12-02 | No third-party Filament tree plugin for areas; the resource shows an indented hierarchy with a parent select | `solution-forest/filament-tree` 4.0.2 does support Filament 5, but one screen does not justify a dependency that constrains the model's columns. Revisit if editors ask for drag-and-drop re-parenting. |
| 31 | 2026-12-02 | **A module owns its own Filament screens.** Resources live in `app-modules/<module>/src/Filament/`, and `AdminPanelProvider` adds a `discoverResources()` / `discoverPages()` call per module instead of every resource living in `app/Filament/` | CLAUDE.md already puts a module's models, Actions and migrations together; splitting its admin screens into `app/` would mean a change to one feature touching two trees and would let a resource quietly reach into another module's models. Cross-module UI goes the other way: `LocaleTabs` and the `CompanySettings` page live in `core`, which catalog may depend on, never the reverse. |
| 32 | 2026-12-02 | `HasImageConversions` pulls in `InteractsWithMedia` itself; a model with images uses the one trait and `implements HasMedia` | Using both traits side by side is a fatal `registerMediaConversions` collision, while a trait's own method cleanly wins over one it inherits. The side effect is the point: a model cannot end up with media but no conversions, so every public image ships the same AVIF/WebP srcset. |
| 33 | 2026-12-02 | **Publishing is only ever an Action, never a form field.** The service form's status select offers draft and archived; `published` is reachable only through the «نشر» record action | `PublishService` is what stamps `published_at` and fires `ContentPublished`, which the seo module turns into a sitemap rebuild from phase 04. A status dropdown that could write `published` would be a second, silent path that skips both. `PublishArea` follows the same rule and additionally activates the ancestors, so a live district can never sit under an inactive city. |

## Hosting pivot — 2026-12-01

The owner's hosting is a Hostinger **shared** plan (`cool-fix.com` and 3 other sites); there is
no VPS. Probing the live server showed the constraint is much wider than the database:

```
disable_functions: system, exec, shell_exec, passthru, popen, proc_open
```

PHP 8.4/8.5 are available and memory_limit reaches 1536M, but no process can be spawned and
nothing can run continuously. The decision was to build on MySQL now and **keep the code
portable**, so moving to a VPS later is a driver swap rather than a rewrite.

| # | Date | Decision | Why |
| --- | --- | --- | --- |
| 18 | 2026-12-01 | **Supersedes ADR 16.** Deployment target is Hostinger **shared hosting**; the database is **MySQL**, not PostgreSQL. `pgvector` and semantic search (phase 14) are dropped | Shared hosting offers MySQL only and no root, so no PostgreSQL server and no extensions. A VPS was offered and declined. |
| 19 | 2026-12-01 | **No Redis.** Cache, sessions and queues all use the `database` driver | No Redis server on shared hosting, and no Redis PHP extension. MySQL tables are the only shared store available. |
| 20 | 2026-12-01 | **No Horizon.** Queues run as a cron-triggered `queue:work --stop-when-empty` each minute | Horizon's supervisor needs `proc_open`, which the server disables. `pcntl` and `posix` are present but not sufficient. |
| 21 | 2026-12-01 | **No Reverb.** The client portal (phase 10) polls on an interval instead of receiving WebSocket pushes | A WebSocket server is a long-running process; shared hosting allows none. |
| 22 | 2026-12-01 | PDFs are rendered with **mPDF** (pure PHP, good Arabic RTL shaping), not `spatie/laravel-pdf` | `spatie/laravel-pdf` drives headless Chromium through Browsershot, which needs `proc_open` and Node. Affects phases 07, 09 and 12. |
| 23 | 2026-12-01 | Backups come from **Hostinger's own backups plus a scheduled SQL export written in PHP**, not `spatie/laravel-backup` | The package shells out to `mysqldump` via `proc_open`. |
| 24 | 2026-12-01 | **Portability rule.** Every capability the host constrains sits behind a Contract in its module: `PdfRenderer`, `SearchEngine`, `RealtimeChannel`, `BackupStore`. Application code depends on the interface, never the driver | This is the whole point of choosing "MySQL now, portable later": a VPS move becomes a config change plus one new driver class, not a rewrite of phases 07–14. |
| 25 | 2026-12-01 | Local development uses **XAMPP's MariaDB 10.4.28** with `utf8mb4_unicode_ci`; only portable SQL is allowed (query builder and migrations, no vendor-specific JSON SQL, no MySQL-8-only collations) | It is already installed, so nothing new is downloaded onto a disk with 8 GB free. The version gap with the production server is a known risk and is verified in phase 08. |

## Blueprint review — 2026-12-01

Eleven contradictions found while reading the starter kit in phase 00, and the owner's rulings on them.

| # | Date | Decision | Why |
| --- | --- | --- | --- |
| 6 | 2026-12-01 | The platform has **14** modules, not 13 | The folder list and the phase 01 acceptance criteria both say 14; the prose count was wrong. |
| 7 | 2026-12-01 | **9** staff roles: super_admin, admin, seo_manager, content_editor, sales_manager, sales_agent, project_manager, site_supervisor, **finance** | `finance` records manual payments in phase 11, so it must exist from phase 01. Blueprint section 7 listed only 8. |
| 8 | 2026-12-01 | Blog URLs: index `/blog`, category `/blog/category/{slug}`, article **`/blog/{slug}`** (category is NOT in the article path) | Shorter, permanent article URLs: re-categorising a post never changes its URL and so never needs a 301. The design kit's `/blog/{category}/{slug}` is overridden. |
| 9 | 2026-12-01 | The **about page** and the **author profile page** move to phase 08 | Neither has a design board. Phase 03 asked for about and phase 05 for the author page, while the design kit scheduled both for phase 08. They are built from existing tokens and components, then design-reviewed. The `authors` model and the article byline stay in phase 05. |
| 10 | 2026-12-01 | Fixed seed list of 15 areas across القاهرة / الجيزة / المدن الجديدة, every one `is_active = false` | Blueprint section 1 had no area list to seed from. Inactive by default so the company only ever activates coverage it can actually deliver. Tree nesting of the new cities is still an open question (see Open questions). |
| 11 | 2026-12-01 | `finishing_levels` lives in **catalog** (description and included items); prices live in **pricing** (`price_rules`) | A finishing level is catalogue content an editor maintains from phase 02; its price is time-versioned commercial data that only arrives in phase 07. Splitting them keeps price history out of the content table. |
| 12 | 2026-12-01 | Company identity (name, logo, phones, WhatsApp, covered areas) is required **before phase 02**, not phase 03 | Phase 02 builds `CompanySettings` and seeds areas; both are empty without it. START-HERE said phase 03. |
| 13 | 2026-12-01 | `testimonials` and `reviews` merge into **one `testimonials` table**: linked to a real project and a real customer, optional `rating`, and both `approved` and `consent` required before it renders | Two tables with no described difference invited duplicate, unverifiable praise. One table with a hard consent gate enforces the "proof over promise, never fake reviews" rule in CLAUDE.md. |
| 14 | 2026-12-01 | Laravel Scout is installed in **phase 05**, not phase 01 | Nothing is searchable before content and portfolio exist. It stays in the CLAUDE.md stack list as a declared dependency. |
| 15 | 2026-12-01 | `composer test`, `composer analyse` and `vendor/bin/pint` are mandatory from **phase 01** onwards | Phase 00 creates no Laravel app, so there is no suite, no `composer.json` and nothing to analyse. |

## Open questions

| # | Question | Blocks |
| --- | --- | --- |
| ~~1~~ | ~~How do the new cities nest in the `areas` tree?~~ **Resolved by ADR 17.** | — |
| 2 | **ADR 4 is at risk.** Docker Desktop cannot install on this machine: C: has 0.28 GB free of 97 GB and the installer needs 575 MiB just to extract, plus WSL2 is not set up. Either free ~10 GB on C: and keep Docker, or switch to native PostgreSQL 17 installed on E: and defer pgvector to phase 14 (with Redis replaced by Memurai, or by the database/file cache and queue drivers during development). See the Notes in `docs/phases/00-setup.md`. | Phase 01 |
