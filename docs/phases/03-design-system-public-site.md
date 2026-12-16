# Phase 03 — Design system and public site

> **نظام التصميم والموقع العام** — بناء مكونات التصميم المعتمد وصفحات الرئيسية والخدمات والمناطق بنفس شكل التصميم بالظبط.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 02.

**References:** `docs/design/README.md`, `docs/design/foundations/*`, `docs/design/pages-desktop-ar/{Home,Services,ServiceDetail,Areas,AreaDetail}.html`, the matching files in `pages-mobile-ar/`, `docs/design/specs/HomeSpec.html`, `P3Spec.html`, `P3Components.html`, `P3States.html`. Live design: https://claude.ai/artifact/VT6s3wgdXRVgWfzAqLxVxL

## Task

1. Wire `resources/css/tokens.css` into Tailwind 4. Self-host IBM Plex Sans Arabic + Manrope (subset Arabic + Latin, preload 400/700, font-display swap). Lucide icons, stroke 1.75, directional icons flip in RTL. No hard-coded colours or sizes.
2. Localised routing: Arabic at the root, English under `/en/`, `<html lang dir>` from locale, hreflang pairs only when both translations are published, slugs per locale.
3. Build the Blade component library with the exact names in the design (x-site.*, x-ui.*, x-home.*, x-service.*, x-area.*, x-level.*, x-process.*, x-testimonial.*, x-lead.form compact). Every component works in RTL and LTR. Show me the full component list before coding.
4. Pages: home, services index, service detail, areas index, area detail. Match section order, spacing and copy of the boards at 1440 and 390. Mobile is its own composition, not scaled desktop. (The about page has no design board; it moved to phase 08.)
5. Content comes from the catalog module and a `HomepageSettings` page (hero, about, strengths, process steps). Empty optional sections are not rendered; a stat with no value is hidden.
6. Header compacts 80 → 68px after 24px scroll; full nav from 1180px, accessible drawer below; sticky Call / WhatsApp / Quote bar below 760px. Every CTA dispatches a dataLayer event (click_whatsapp, click_phone, cta_quote).
7. No carousel library (CSS scroll-snap), no map API on the homepage, CSS ≈ 30 KB. Hero image eager with fetchpriority=high, every other image lazy with srcset and width/height.
8. Compare screenshots of each page at 1440 and 390 with the boards and list the differences you could not resolve.

## Acceptance criteria

- [x] All five pages render from CMS data in Arabic and English
- [x] Visual match with the design boards at 1440 and 390 (differences listed)
- [x] Lighthouse mobile on home and a service page: Performance ≥ 90, Accessibility ≥ 95
- [x] No text is hard-coded in Blade; all UI strings are in lang/ar.json and lang/en.json
- [x] prefers-reduced-motion disables all animation

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-03: design system and public site`


## Notes

### What was built

- `resources/css/` is the design system: `tokens.css` (extended with every literal
  the boards use), then `base`, `layout`, `components`, `pages`, `placeholders`
  and `fonts`. No component file holds a raw colour, size, radius or shadow,
  and a test fails the build if one appears. **64 KB raw, 13 KB gzipped**,
  including Tailwind's own preflight — inside the brief's ~30 KB target read as
  transfer size.
- Both families are self-hosted and subset in `public/fonts` (568 KB across ten
  files, one per script per weight). The live site makes no request to Google.
  The locale's 400/700 are preloaded; `font-display: swap` throughout.
- 52 Blade components under `resources/views/components/`, the names the design
  fixes: `x-site.*`, `x-ui.*`, `x-home.*`, `x-service.*`, `x-area.*`,
  `x-level.card`, `x-process.timeline`, `x-lead.form`, `x-form.*`, plus the one
  layout.
- Six Actions in `catalog` build the pages; the controllers hold no logic.
- `HomepageSettings` (hero, about, commitments, process, property types, FAQ)
  and two new `areas` columns (`notes`, `faqs`) are the editable content, all
  seeded with the boards' own approved copy.
- 164 tests, Larastan level 8 with no ignores and no baseline, Pint clean.

### Lighthouse

Measured with Lighthouse 12.8.2, mobile form factor and its default throttling.

| Page | Performance | Accessibility | SEO | LCP | TBT | CLS |
| --- | --- | --- | --- | --- | --- | --- |
| `/` | 97 | 100 | 100 | 2.2 s | 0 ms | 0 |
| `/services` | 98 | 100 | 100 | 2.1 s | 0 ms | 0 |
| `/services/{slug}` | 98 | 100 | 100 | 2.2 s | 0 ms | 0 |
| `/areas` | 97 | 100 | 100 | 2.3 s | 0 ms | 0 |
| `/areas/{slug}` | 98 | 100 | 100 | 2.1 s | 0 ms | 0 |
| `/en/` | 98 | 100 | 100 | 2.0 s | 0 ms | 0 |

**Read these with the caveat they deserve.** `php artisan serve` sends no
compression and no cache headers, and against it the same pages score **82-91**
with LCP ~3.4 s. Lighthouse's only two scored opportunities were exactly those
— 158 KiB of 409 KiB — so `public/.htaccess` now configures `mod_deflate`,
`mod_brotli` and a year's immutable cache on the fingerprinted assets, and the
numbers above were taken through a local gzip proxy that reproduces that. The
real figure on Hostinger will differ again (opcache, their PHP-FPM, real
latency), and none of this is field data. Re-measure after the first deploy.

### Differences from the boards I could not resolve

1. **`.amap`, `.zone`, `.reg-h` and `.lc-feat` have no CSS anywhere in the kit.**
   The areas board draws all four in its markup, but no stylesheet in
   `docs/design/` defines them — I grepped every file. They are built here from
   the homepage's `.map` and the `.pill`/`.shead` treatments, which is the
   nearest thing the kit does define. **Needs a design review.**
2. **Featured projects, testimonials and the hero's "selected project" card do
   not render.** Their models arrive in phase 05. This is the "empty optional
   sections are not rendered" rule, not a gap — three placeholder cards under a
   heading would be exactly the invented proof the brand rules forbid.
3. **The boards overflow horizontally at 390 and this site does not.** A
   `.g12` keeps its twelve tracks on mobile in the boards, and eleven 40px
   column gaps are a 440px floor on the grid's width. Here the tracks collapse
   to one below 760px. The board's own composition is unchanged; only the
   overflow is gone.
4. **`label-content-name-mismatch` still flags the footer's social links.** They
   follow the correct ARIA pattern — the two-letter mark is `aria-hidden` and
   the link is named by its platform — but axe compares the accessible name to
   the rendered text either way. The audit carries weight 0 and Accessibility is
   100. Worth revisiting when the real social links and an icon set arrive.
5. **The service page prints no per-stage duration unless an editor set one.**
   The board shows a `[المدة]` placeholder; the real figure depends on area and
   level and belongs in the customer's quote, not in a promise on a page.

### Open for a later phase

- The quote form renders and validates in the browser but **submits nowhere**:
  the lead pipeline, the `generate_lead` event after commit, and the thank-you
  page behind a signed token are phase 04. The button carries its tracked CTA
  event and points at the full form.
- `x-ui.pagination` exists and is unused until phase 05 gives the listings more
  than one page.
- A service x area landing page is flagged on the pills (`hasLocalPage`) but has
  nowhere to link yet; phase 04 creates those pages.
