# Phase 02 — Catalog: settings, services, areas, materials

> **الكتالوج** — بيانات الشركة والخدمات والمناطق والخامات، وإدارتها كلها من لوحة التحكم.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 01.

**References:** `docs/blueprint.md` section 4 (core, catalog); `docs/design/specs/P3Spec.html` (areas tree, area_service pivot).

## Task

1. core: `branches`; `CompanySettings` (name, phones, WhatsApp, emails, socials, logo, working hours, address nullable, service-area-business flag, verified stats with nullable values) via spatie/laravel-settings with a Filament settings page.
2. catalog:
   - `service_categories`, `services` (translatable name/slug/summary, content as Filament Builder blocks: overview, included checklist, stages timeline, materials, levels, FAQs; hero + card image; card variant; featured; sort; status enum; starting_price nullable; price_unit).
   - `service_features`.
   - `finishing_levels` (economic, standard, premium, super_lux) with descriptions and included items, no price field.
   - `areas` self-referencing tree (governorate > city > district), slug per locale, lat/lng, image, is_active; `area_service` pivot with is_active and nullable landing_page_id.
   - `material_categories`, `materials` (brand, quality tier, unit, price, images), `brands`.
3. Filament resources for all of the above: tree view for areas, drag-sort for services, media uploads with AVIF/WebP conversions 400/800/1200/1600, Arabic/English tabs for translatable fields.
4. Seeders — all areas seeded with `is_active = false`; the company activates only what it really covers. Arabic name + English slug:
   - **القاهرة** (`cairo`): مدينة نصر `nasr-city`, مصر الجديدة `heliopolis`, المعادي `maadi`, القاهرة الجديدة `new-cairo`
   - **الجيزة** (`giza`): الدقي `dokki`, المهندسين `mohandessin`, الشيخ زايد `sheikh-zayed`, 6 أكتوبر `6th-october`
   - **المدن الجديدة** (`new-cities`): التجمع الخامس `fifth-settlement`, العاصمة الإدارية `new-capital`, الشروق `shorouk`, العبور `obour`, مدينتي `madinaty`, الرحاب `rehab`, المستقبل سيتي `mostakbal-city`

   Open point to settle before writing the seeder: the tree is governorate > city > district, but "المدن الجديدة" is not a governorate, and التجمع الخامس / مدينتي / الرحاب sit administratively inside القاهرة الجديدة. Confirm the intended nesting with me first; do not invent it.

   Also seed the five service categories with their services, in `draft` status.
5. Actions + Pest tests for create / update / publish. Publishing fires `ContentPublished`.

## Acceptance criteria

- [ ] Company data changes from the admin without touching code
- [ ] A service with Builder blocks, images and two languages can be created and published
- [ ] Areas display as a tree; only active areas are returned by the public query scope
- [ ] ContentPublished is dispatched on publish (test)

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-02: catalog`
