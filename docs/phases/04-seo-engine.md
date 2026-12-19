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

- [ ] Google Rich Results Test passes for home, service, area, landing page — **not run**, see Notes
- [x] Changing a slug creates a working 301
- [x] A landing page that fails the uniqueness checks cannot be published
- [x] Sitemaps update after publishing and exclude noindex pages
- [x] llms.txt is generated from live data

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-04: seo engine`

## Notes

### What was built

- **`seo_meta`** is polymorphic and carries a translatable title and description, a
  canonical, robots flags, an OG image and schema overrides. `Service`, `Area` and
  `LandingPage` answer the `HasSeo` contract; the module reads them through a
  `SeoSource` registry rather than importing them (ADR 43).
- **One `BuildSeoData` Action** produces the whole head — title, description,
  canonical, hreflang, robots, OG/Twitter and the JSON-LD graphs — and
  `<x-seo.head>` renders it. The three phase-03 controllers no longer assemble
  strings.
- **JSON-LD** per page type: `HomeAndConstructionBusiness` + `WebSite` + `FAQPage`
  on the home page, `BreadcrumbList` + `ItemList` on the two listings,
  `BreadcrumbList` + `Service` + `FAQPage` on a service and a landing page, and
  `BreadcrumbList` + `Place` + `FAQPage` on an area. The business graph reads
  `CompanySettings` only: with no verified address it emits no `address`, and it
  never emits a rating.
- **Landing pages** at `/services/{service}/{area}` in both locales, built from the
  `ServiceArea` board, with the publish gate, the admin resource and the
  `area_service.landing_page_id` foreign key that has been waiting since phase 02.
- **Redirects** are written automatically when a slug changes, resolved before the
  404 in both locales with the query string preserved, and 404s are counted in
  `not_found_hits` with a "create redirect" action in the admin.
- **`robots.txt`, `llms.txt`, `sitemap.xml`** and the per-type sitemaps are routes
  built from the registry and cached, cleared on `ContentPublished` (ADR 45).
- **Internal links** are generated into a table and rescored into the SEO checklist.

### Left open

1. **No landing page can be published.** This is ADR 46, not an oversight: the
   "at least one local project" check reads a `LocalProjectCount` contract that
   returns 0 until `portfolio` arrives in phase 05. The gate, the content, the
   route, the page and the tests are all delivered; the button reports exactly
   what is missing. One page is published in the local dev database by hand so
   the template could be reviewed in a browser — the seeder does not do this.
2. **Google's Rich Results Test was not run.** It has no API and the site is not
   deployed, so there was nothing to submit. The JSON-LD is instead asserted
   structurally in `StructuredDataTest` against the types and required properties
   the blueprint names. The box stays unticked rather than claim a pass nobody saw.
3. **Article, Person, CollectionPage and the project, post and image sitemaps**
   have no data to read yet. Phase 05 adds each by registering one `SeoSource`.
4. **The local-projects band on the landing page renders nothing**, the same way
   the homepage's projects band does, until phase 05.
5. **`not_found_hits` has no pruning.** A crawler can grow it without bound. A
   retention sweep belongs with the other scheduled work in phase 08.

### Verified

`composer test` 219 passing, `composer analyse` clean at level 8 with no baseline,
`vendor/bin/pint --test` clean. Every page type was opened in a browser in both
locales and its head read from the rendered HTML: one `<h1>`, a canonical, the
ar-EG/en/x-default trio and the expected JSON-LD graphs on each. The landing page
was checked at 1440 and 375 with no horizontal overflow.
