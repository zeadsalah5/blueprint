# Finishing Company Platform

SEO-first business platform for an Egyptian finishing & maintenance company
(Cairo, Giza, new cities). Public website + Admin panel + Client portal + Field app.
Primary language: Arabic (RTL, ar-EG) served at the root. English under /en/.

## Stack
- Laravel 13, PHP 8.4, **MySQL** (see ADR 18-25 in docs/decisions.md)
- Filament 5 (Livewire 4): panels /admin (staff), /portal (customers), /field (site supervisors)
- Public site: Blade + Livewire 4 + Alpine + Tailwind 4 + Vite, server-rendered
- Modules via internachi/modular in app-modules/
- spatie: permission, medialibrary, translatable, settings, activitylog, data,
  sitemap, schema-org. Laravel Pennant for feature flags. Laravel Scout for search.
- PDFs: mPDF behind a PdfRenderer contract. NOT spatie/laravel-pdf (needs proc_open).
- Tests: Pest 4. Static analysis: Larastan level 8. Style: Pint. Refactors: Rector.

## Host constraints — read before choosing any package
Production is Hostinger **shared hosting**. The server sets
`disable_functions: system, exec, shell_exec, passthru, popen, proc_open`
and runs no long-lived processes. Therefore:
- Cache, session and queue drivers are `database`. There is no Redis.
- No Horizon, no Reverb, no pgvector, no Meilisearch, no Browsershot, no mysqldump.
- The queue is drained by cron calling `queue:work --stop-when-empty` each minute.
- Real-time UI polls; it never assumes a socket.
- Before adding any package, check it does not shell out and does not need a daemon.

## Portability rule (ADR 24)
Every host-constrained capability lives behind a Contract in its module —
`PdfRenderer`, `SearchEngine`, `RealtimeChannel`, `BackupStore`. Application code depends on
the interface only, so moving to a VPS later means adding a driver and changing config, never
rewriting features. Only portable SQL: query builder and migrations, no vendor-specific JSON
SQL, no MySQL-8-only collations. Charset `utf8mb4`, collation `utf8mb4_unicode_ci`.

## Design (UI/UX) — source of truth
- Read docs/design/README.md before any front-end work. It maps every template to its route,
  Blade components, Filament data and schema.
- Tokens live in resources/css/tokens.css (Tailwind 4 @theme). Never hard-code colours, sizes,
  radii or shadows; add a token instead.
- Match the HTML boards in docs/design/pages-desktop-ar and pages-mobile-ar: section order,
  spacing, copy and component names (x-site.*, x-home.*, x-service.*, x-area.*, x-project.*,
  x-blog.*, x-lead.*, x-form.*, x-ui.*). Mobile is its own composition, not scaled desktop.
- Fonts: IBM Plex Sans Arabic + Manrope, self-hosted and subset. Icons: Lucide, stroke 1.75.
- Screens not in the design kit (admin theme, calculator, portal, etc.): build them from the
  same tokens and components, then ask for a design review before polishing.

## Architecture rules
- Business logic lives ONLY in Actions (app-modules/*/src/Actions), one public handle() each.
- Controllers, Livewire components and Filament resources call Actions; no logic inside them.
- Data crosses boundaries as spatie/laravel-data DTOs. Statuses are backed PHP enums.
- Modules never import another module's Models directly. Use Events or a Contract in that module.
- Every state change (lead status, payment, publish) runs in a DB transaction, fires a domain Event
  and is recorded in the activity log.
- Money = integer piasters (EGP x 100). Never floats. Format with a Money value object.
- Dates stored UTC, displayed Africa/Cairo.
- Every table: bigint id + ulid (used in public URLs/APIs), timestamps; soft deletes on business data.
- Translatable text columns are JSON (spatie/laravel-translatable). UI strings in lang/ar.json, lang/en.json.
- Page content uses Filament Builder blocks; templates fix the order, editors fill content;
  empty optional blocks are not rendered.
- Images via medialibrary with AVIF/WebP conversions (400/800/1200/1600); never stored in the DB.
- New features go behind a Pennant flag until approved.

## SEO rules (non-negotiable)
- Every public model implements HasSeo (seo_meta polymorphic): title, description, canonical,
  robots, og image, schema overrides.
- One H1 per page. Server-rendered HTML; core content must not depend on JS.
- JSON-LD generated per page type by the seo module (see docs/blueprint.md section 5).
- Changing a slug auto-creates a 301 redirect.
- Service x Area landing pages publish only when they pass the uniqueness checks.
- noindex: drafts, filtered listings, search, thank-you, unpublished combos.
- Never output fake reviews, fake addresses, fake statistics or invented prices.

## UI rules
- RTL first, mobile first. Sticky Call / WhatsApp / Quote bar below 760px.
- Every CTA fires a tracked dataLayer event; generate_lead only after the lead is saved.
- Core Web Vitals targets on mobile: LCP < 2.5s, INP < 200ms, CLS < 0.1.
- prefers-reduced-motion disables all animation.

## Workflow
- Each phase has its own file in docs/phases/. Before coding: read it, docs/blueprint.md and docs/design/README.md.
- Never start the next phase on your own; stop after the commit and report.
- Plan first, then implement module by module. Write Pest tests for every Action.
- Before finishing: run `composer test`, `composer analyse`, `vendor/bin/pint`.
- Small commits with clear messages. Never commit .env or secrets.
- Update docs/decisions.md (ADR log) when making an architectural choice.
