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

- [x] A project with before/during/after photos appears automatically on its service and area pages
- [x] Article TOC, tables, callouts and FAQ block render as in the design; FAQ adds FAQPage schema
- [x] Projects filters update the URL and filtered pages are noindex
- [x] Search returns grouped results in Arabic and English
- [x] Unapproved or no-consent reviews never render

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-05: content, portfolio and search`

## Notes

### Deferred to phase 08
- **`pages`.** The brief lists it under this phase, but every page it would serve
  (about, contact, terms, privacy) is phase 08 work by ADR 9 and has no design
  board here. Building the table now would mean guessing its block set from
  pages nobody has designed, so it moves with the pages it serves.
- **`tags` / `taggables`.** Articles are organised by one category, which is what
  the blog boards show. Nothing in this phase's design asks for a second,
  crossing taxonomy, and an unused table is a migration to maintain for nothing.
- **The author page.** Already called out in the task: no design board, so the
  route moved to phase 08. `authors` and the article byline are built and in use.

### The publish gate: a contradiction in the design kit
`docs/design/specs/P3States.html` shows a service x area page publishing on
**150 words and either a documented project or three local FAQs**.
`docs/blueprint.md` section 5 — and phase 04's implementation — require
**300 words and at least one documented project**. The stricter rule was kept:
the whole point of the gate is to stop doorway pages, and "or three local FAQs"
lets a page publish with no evidence of local work at all, which is the exact
failure the rule exists to prevent. The spec is the odd one out and should be
corrected rather than the code.

### Bands deliberately absent or reduced
- **The blog's newsletter band is not rendered.** The board itself says it
  appears only if the company runs a mailing list. There is none, and no
  provider is configured, so a subscribe box would be a form that silently
  discards the address.
- **"Most read" is the newest four, not the most read.** There is no view
  counter yet. Ordering four articles by an invented popularity would be the
  same fiction as an invented statistic, which the brand rules forbid outright.
  The band is honest about being recent rather than popular; when a counter
  exists, only the query behind it changes.

### Hand-created dev sample rows
The dev database holds rows that **no seeder creates**, made by hand to preview
the templates: the project `sample-fifth-settlement-apartment`, the article
`apartment-finishing-cost`, four stage photographs on that project (added while
verifying the before/after slider, which cannot render without a Before and an
After), and the landing page for `electrical-works` x `fifth-settlement`. A
fresh database will not have them, so the pages will look empty until an editor
adds content. Nothing in the test suite depends on them.

### Fixed while verifying
Two real bugs surfaced in the browser that the tests had missed, both because
the tests built URLs directly instead of going through the page:
- **The projects filter bar silently did nothing.** The desktop `<select>` and
  the mobile sheet's radios carried the same `name`s inside one `<form>`. A
  hidden control is still submitted, so every filter went out twice and PHP
  kept the last — the sheet's empty "any" — wiping the visitor's choice. The
  sheet is now a form of its own, and `ShowcaseTest` asserts the bar's form
  closes before the sheet begins.
- **`sitemap-blog-categories.xml` returned 404.** The route constrained the
  type to `[a-z]+`, which a compound type like `blog-categories` cannot match,
  while the sitemap index advertised that exact file — so Search Console would
  have reported the whole index as broken. The constraint now allows hyphens,
  and `BlogTest` fetches every URL the index advertises.

### Changed while meeting the landing-page criterion
Publishing a landing page for real exposed that a page published on its Arabic
intro still served an **indexable** English URL with a heading and no prose —
a doorway page by the SEO rules' own definition. `SeoPageContext::forRecord`
now takes an optional `indexable`, and the landing controller passes
`noindex` for a locale whose intro is empty. The sitemap already listed only
the locales that have an intro; this closes the same hole for a crawler that
arrives by any other route.

### A portability bug only CI could catch
`DatabaseSearch::search()` built its per-type counts from the same query
builder as the hit list, so the `group by type` inherited
`order by case when title like ? ... , title`. **MariaDB 10.4 allows that;
MySQL 8.0 rejects it** with `1055 ... incompatible with sql_mode=only_full_group_by`.
Production is MySQL, so site search would have thrown on every query while
259 local tests stayed green — ADR 25's scenario exactly. The filter and the
ranking are now separate methods (`matching()` and `ranked()`), and only the
one that returns rows is ordered.

Worth recording for later phases: `ONLY_FULL_GROUP_BY` is **already** in the
local session's `sql_mode` (Laravel's `strict => true` sets it, and the local
server is MariaDB 10.4.28), and MariaDB still permitted the statement. This
is an engine behaviour difference that no local configuration closes, so the
MySQL 8.0 service in CI is the only guard against this class. The one other
`groupBy` in the codebase, `GetActiveRegions::activeServiceCounts()`, was
checked and is safe: it selects the grouped column and an aggregate, and
orders by nothing.

### What was verified, and how
- All six pages at 1440 and 390, in both locales (24 combinations):
  `document.documentElement.scrollWidth - window.innerWidth` is 0 at 390 and
  negative (the scrollbar gutter) at 1440, and each page has exactly one `<h1>`.
- Gallery stage tabs move `aria-selected` and leave exactly one panel visible.
- The before/after slider is a real `<input type="range">`, so it is
  keyboard-operable, and it mirrors correctly for RTL: the clip inset is
  `100 - value` and the handle uses the logical `inset-inline-start`.
- The article TOC highlight tracks the heading in view (`#factors` to `#level`
  at 940px of scroll, to `#compare` at 1380px) and the reading-progress bar
  runs 0 to 100% across the body's scroll extent.
- The projects listing filters with no JavaScript: it is a plain
  `<form method="get">` whose `<noscript>` submit button is what sends it, and
  `ShowcaseTest` exercises the filtered URL with no JS involved at all.
- The service x area landing page was published through `PublishLandingPage`,
  which **refused** the first attempt at 255 words and accepted it at 396, with
  the local-project check satisfied by the real `DocumentedProjects` counter
  through its services-pivot branch. It serves at
  `/services/electrical-works/fifth-settlement` and is listed in
  `sitemap-landings.xml`.

### Left open
- **The TOC highlight and the progress bar are inert under
  `prefers-reduced-motion`,** by design (`CLAUDE.md` requires it). The browser
  pane requests reduced motion, so both were verified by running the same code
  with that guard bypassed rather than through the shipped bundle. The guard
  itself is one line and reads correctly, but no automated test covers the
  motion-allowed path.
- **The reading-progress bar measures `.art` only.** On the thin sample article
  the body is 941px against a 900px viewport, so the bar fills within 41px of
  scrolling. That is correct arithmetic on short content, not a defect, but it
  has not been seen against a full-length article.
- **`composer test` needs `memory_limit` above 128M.** `ServiceMediaTest` dies
  with an allocation failure in `spatie/image-optimizer` at the PHP default.
  `php -d memory_limit=1G vendor/bin/pest` passes; `php artisan test` spawns a
  child that drops the flag, so raise it in `php.ini` instead. CI is unaffected.
