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

- [ ] All five pages render from CMS data in Arabic and English
- [ ] Visual match with the design boards at 1440 and 390 (differences listed)
- [ ] Lighthouse mobile on home and a service page: Performance ≥ 90, Accessibility ≥ 95
- [ ] No text is hard-coded in Blade; all UI strings are in lang/ar.json and lang/en.json
- [ ] prefers-reduced-motion disables all animation

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-03: design system and public site`
