# Phase 04 — SEO engine

> **محرك الـ SEO** — Meta وSchema وSitemap وRedirects وصفحات خدمة × منطقة بشروط تمنع المحتوى المكرر.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 03.

**References:** `docs/blueprint.md` section 5; `docs/design/pages-desktop-ar/ServiceArea.html`; `docs/design/specs/P3Spec.html` (SEO guardrails).

## Task

1. `seo_meta` polymorphic + `HasSeo` contract on every public model. Filament SEO tab on each resource with SERP preview and a checklist score (title 30–60 chars, description 70–160, one H1, alt-text coverage, internal links count, keyword cluster assigned).
2. JSON-LD builders per page type using spatie/schema-org (table in blueprint section 5). Business schema from CompanySettings only; never invent reviews, ratings or addresses.
3. `landing_pages` (service × area) rendered with the ServiceArea design: unique intro, local facts, local steps, local FAQs, linked local projects. Publish is blocked unless: ≥ 300 unique words, ≥ 1 local project, similarity to other landing pages < 60% (shingle/Jaccard check). Only published combos are linked or in the sitemap.
4. `keyword_clusters` with exactly one owning URL; warn on cannibalisation.
5. Redirect manager: automatic 301 on slug change; 404 log with hit counts and a "create redirect" action.
6. Split XML sitemaps (services, areas, landings, projects, posts, images) regenerated on `ContentPublished`; `robots.txt` and `llms.txt` generated from the DB and editable in settings.
7. Canonical on every page; hreflang (ar default, en); noindex for drafts, filtered listings, search, thank-you and unpublished combos.
8. Automatic contextual internal links: service ↔ areas ↔ projects ↔ posts.
9. Pest tests asserting rendered meta tags and JSON-LD for each page type.

## Acceptance criteria

- [ ] Google Rich Results Test passes for home, service, area, landing page
- [ ] Changing a slug creates a working 301
- [ ] A landing page that fails the uniqueness checks cannot be published
- [ ] Sitemaps update after publishing and exclude noindex pages
- [ ] llms.txt is generated from live data

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-04: seo engine`
