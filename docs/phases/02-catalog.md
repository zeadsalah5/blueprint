# Phase 02 — Catalog: settings, services, areas, materials

> **الكتالوج** — بيانات الشركة والخدمات والمناطق والخامات، وإدارتها كلها من لوحة التحكم.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 01.

**References:** `docs/blueprint.md` section 4 (core, catalog); `docs/design/specs/P3Spec.html` (areas tree, area_service pivot).

## Task

1. core: `branches`; `CompanySettings` (name, phones, WhatsApp, emails, socials, logo, working hours, address nullable, service-area-business flag, verified stats with nullable values) via spatie/laravel-settings with a Filament settings page.
2. catalog:
   - `service_categories`, `services` (translatable name/summary; **one shared Latin `slug`**, not translatable — ADR 26; content as Filament Builder blocks: overview, included checklist, stages timeline, materials, levels, FAQs; hero + card image; card variant; featured; sort; status enum; starting_price nullable; price_unit).
   - `service_features`.
   - `finishing_levels` (economic, standard, premium, super_lux) with descriptions and included items, no price field.
   - `areas` self-referencing tree (governorate > city > district) on a plain `parent_id` (ADR 27), one shared Latin `slug` with a unique index (ADR 26), lat/lng, image, is_active; `area_service` pivot with is_active and nullable landing_page_id.
   - `material_categories`, `materials` (brand, quality tier, unit, price, images), `brands`.
3. Filament resources for all of the above: tree view for areas, drag-sort for services, media uploads with AVIF/WebP conversions 400/800/1200/1600, Arabic/English tabs for translatable fields.
4. Seeders — the `areas` tree, governorate > city > district. Every node is seeded with
   `is_active = false`, so the company activates only what it really covers. Arabic name + English slug:

   - **القاهرة** `cairo`
     - مدينة نصر `nasr-city`
     - مصر الجديدة `heliopolis`
     - المعادي `maadi`
     - القاهرة الجديدة `new-cairo`
       - التجمع الخامس `fifth-settlement`
       - مدينتي `madinaty`
       - الرحاب `rehab`
     - الشروق `shorouk`
     - العبور `obour`
     - العاصمة الإدارية `new-capital`
     - المستقبل سيتي `mostakbal-city`
   - **الجيزة** `giza`
     - الدقي `dokki`
     - المهندسين `mohandessin`
     - الشيخ زايد `sheikh-zayed`
     - 6 أكتوبر `6th-october`

   There is deliberately no "المدن الجديدة" node: it is not a governorate. The standalone new
   cities sit directly under القاهرة as cities. Grouping is by how customers search, not by
   administrative accuracy — العبور actually belongs to القليوبية and the العاصمة الإدارية has
   its own authority. Revisit only if the company opens a branch that needs real administrative
   scoping.

   Also seed the five service categories with their services, in `draft` status.
5. Actions + Pest tests for create / update / publish. Publishing fires `ContentPublished`.

## Acceptance criteria

- [x] Company data changes from the admin without touching code
- [x] A service with Builder blocks, images and two languages can be created and published
- [x] Areas display as a tree; only active areas are returned by the public query scope
- [x] ContentPublished is dispatched on publish (test)

## Notes

Done, verified in the browser at `/admin` as well as by the suite: 101 Pest tests pass,
Larastan level 8 is clean with no ignores or baseline, `vendor/bin/pint --test` passes, and
`php artisan migrate:fresh --seed` runs clean.

**The seeded area count is 25 rows, not 22.** ADR 29 says "22 areas across three
governorates", and that is 22 cities and districts plus the 3 governorates holding them —
10 cities + 3 districts under القاهرة, 8 under الجيزة, 1 under مطروح. Every one is
`is_active = false`. `CatalogSeederTest` asserts all three numbers so the reading cannot
drift again.

**Things deliberately left empty rather than invented.** The five seeded service categories
and their 15 services carry a name and a slug and nothing else — no summary, no Builder
blocks, no `starting_price`, no image — and all sit in `draft`. The four finishing levels are
seeded with names and order only, `is_active = false`, because what a level includes is a
commitment to the customer. `CompanySettings` stays as the migration left it. All of this is
the "never invent a claim, a price or a statistic" rule applied to seed data, and
`CatalogSeederTest` locks it in.

**Open for later phases:**
- The `area_service` pivot is seeded empty on purpose: which services the company offers
  where is a commercial decision taken from `/admin`. `landing_page_id` has no foreign key
  and stays null until the seo module fills it in phase 04.
- Areas are re-parented with a plain select (ADR 30). Drag-and-drop re-parenting was not
  built; revisit if editors ask.
- The admin screens follow the tokens and `BrandPalette`, but none of them is in the design
  kit, so they still need the design review CLAUDE.md asks for before polishing.
- `ServiceFeature` has a model and a table but no admin screen yet: the same content is
  served today by the "ما يشمله العمل" Builder block, and a second editing surface for it
  would only invite divergence. It gets a relation manager when a public template needs the
  separate icon + title rendering.

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-02: catalog`
