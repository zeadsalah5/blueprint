# Phase 05 — Content, portfolio and search

> **المحتوى ومعرض الأعمال والبحث** — المدونة والمقالات والمشاريع المنفذة بقبل وبعد، والتقييمات الموثقة، والبحث في الموقع.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 04.

**References:** `docs/design/pages-desktop-ar/{Projects,ProjectDetail,Blog,BlogCategory,Article,Search}.html` + mobile versions; `docs/design/specs/P3Spec.html`, `P3States.html`, `P4Spec.html`, `P4Components.html`.

## Task

1. content module: `pages`, `posts` (body = Filament Builder JSON blocks: rich text, figure, table, quote, callout, inline CTA, FAQ; TOC built server-side from h2/h3; reading time; related services and projects), `blog_categories`, `authors` (engineer profiles with role, bio, credentials), `faqs` (polymorphic).
2. portfolio module: showcase projects (area, property type, size m², finishing level, duration, services, materials, optional challenges & solutions), images with stage before/during/after and alt/caption per locale, `testimonials` — one table only, no separate `reviews` — linked to a real project and a real customer, with an optional `rating`; publishing requires both `approved` and `consent`.
3. Public pages per the boards: projects listing with Livewire filters in the query string (first page server-rendered, filtered URLs noindex, canonical strips filters, empty and loading states); case study with stage tabs, before/after slider and progressive lightbox; blog home `/blog`, category `/blog/category/{slug}`, article `/blog/{slug}` with sticky TOC and reading progress. (The author page has no design board; it moved to phase 08 — the `authors` model and the article byline still belong here.)
4. Global search `/search` with Laravel Scout (database driver now, Meilisearch-ready) across services, projects, posts and areas, per locale, grouped results with type tabs, suggestions, no-results state, noindex.
5. CMS states from P3States: editor-only draft preview bar, empty gallery stages disabled, missing optional sections collapse, related-projects fallback chain (3 latest in category, else CTA block).

## Acceptance criteria

- [ ] A project with before/during/after photos appears automatically on its service and area pages
- [ ] Article TOC, tables, callouts and FAQ block render as in the design; FAQ adds FAQPage schema
- [ ] Projects filters update the URL and filtered pages are noindex
- [ ] Search returns grouped results in Arabic and English
- [ ] Unapproved or no-consent reviews never render

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-05: content, portfolio and search`
