# Project audit — 2026-12-23

An audit of the platform as it stands, against the live preview at
<https://bubbly-lightgray-mallard-33.hostingersite.com>.

Everything below was measured, not assumed. Where a check found nothing wrong,
it says so: inventing a problem to look thorough would waste the next
developer's week.

**The headline:** the codebase is in good shape and the front end is better
than most. Almost every visible defect on the live site traces to **two**
causes, not dozens — the company settings are empty, and the lead pipeline is
not built yet. Neither is a code bug.

## 1. Architecture

Laravel 13.44.1 on PHP 8.4, Filament 5, MariaDB, `internachi/modular` with
**14 modules** under `app-modules/`:

```
aftercare  ai  analytics  catalog  content  core  crm  identity
notifications  portfolio  pricing  projects  sales  seo
```

Only `core`, `identity`, `catalog`, `seo`, `content` and `portfolio` carry code
today; the rest are placeholders for later phases.

The rules in `CLAUDE.md` are followed in practice, not just written down:

- Business logic sits in Actions with one `handle()` each; controllers and
  Filament resources call them.
- Data crosses module boundaries as `spatie/laravel-data` DTOs; statuses are
  backed enums.
- Host-constrained capabilities sit behind contracts in `core` —
  `SearchEngine`, `LocalProjectCount`, `PdfRenderer` — so the shared-hosting
  limits are a driver choice rather than a rewrite (ADR 24).
- Money is integer piasters. Dates are stored UTC, displayed Africa/Cairo.
- Every public model implements `HasSeo` against a polymorphic `seo_meta` row.

Module dependencies run one way and stay acyclic:
`content`/`portfolio` → `catalog` → `seo` → `core` (ADR 51). Where a lower
module needs something from a higher one it inverts through a contract in
`core`; `LocalProjectCount` is the only such case.

## 2. Features that exist

Phases 00–05 are built, tested and pushed.

| Area | State |
| --- | --- |
| Service catalogue, categories, finishing levels, materials, brands | built |
| Areas (25, with a parent/child tree) and area × service pivot | built |
| Service × area landing pages with a real publish gate | built |
| Design system, tokens, RTL-first public site in two locales | built |
| SEO engine: `seo_meta`, JSON-LD, sitemaps, `robots.txt`, `llms.txt`, redirects, 404 tracking, internal-link graph | built |
| Blog: posts, categories, authors, Builder-block bodies, server-side TOC | built |
| Portfolio: showcase projects, staged images, testimonials behind approval **and** recorded consent | built |
| Site search across services, areas, posts and projects, per locale | built |
| Admin panel: 18 Filament resources | built |

Test suite: **259 passing, 2006 assertions**, across 31 test files. Larastan is
clean at level 8 with no baseline and no ignores. Pint is clean.

## 3. Database

47 tables. The business tables:

```
areas, area_service, services, service_categories, service_features,
finishing_levels, landing_pages, materials, material_categories, brands,
posts, post_categories, post_service, authors, faqs, faqables,
projects_showcase, showcase_images, showcase_service, testimonials,
customers, branches, users, search_documents, seo_meta, internal_links,
redirects, not_found_hits, keyword_clusters, activity_log, media, settings
```

Every table carries a `bigint id` plus a `ulid` for public URLs, timestamps,
and soft deletes on business data. Translatable text is JSON. Charset is
`utf8mb4` / `utf8mb4_unicode_ci` throughout.

**There is no `leads`, `quotes`, `appointments` or `payments` table.** That is
the single largest gap, and it is phase 06's job.

## 4. Routes

89 routes. 28 public (14 per locale, Arabic at the root and English under
`/en`), plus `robots.txt`, `llms.txt` and the sitemaps.

```
/                      /services            /services/{slug}
/services/{service}/{area}                  /areas
/areas/{slug}          /projects            /projects/{slug}
/blog                  /blog/category/{slug}  /blog/{slug}
/search
```

**Not one POST route exists.** Nothing on this site can receive a submission.

## 5. UI/UX

Measured on the live site at 1440 and 390, in both locales.

**What is right**, and worth not breaking:

- Zero horizontal overflow at either width, in either locale.
- Exactly one `<h1>` per page; heading order is sound (homepage: 1 h1, 11 h2,
  25 h3).
- `lang="ar-EG" dir="rtl"` and `lang="en" dir="ltr"` resolve from the URL
  alone — no sniffing, so one URL is never two languages.
- A skip link, 10 `aria-label`s, `aria-expanded`/`aria-haspopup` on every
  disclosure, and `role="tab"`/`aria-selected` on the gallery tabs.
- Fonts self-hosted and subset, with three `rel="preload"` hints.
- The before/after slider is a real `<input type="range">`, so it works from
  the keyboard, and it mirrors correctly for RTL using the logical
  `inset-inline-start`.
- The projects filter is a real `<form method="get">` that works with
  JavaScript off.

**Issue 5.1 — the quote form cannot submit.** *Severity: critical (business).*

The `#cta` section on the homepage, and `x-lead.form` wherever it appears,
renders a name field and a phone field inside
`<form class="col" novalidate>` — **no `action`, no `method`, no CSRF token,
no submit handler.** A visitor can type their phone number and nothing
happens.

This is deliberate and documented in the component itself: *"a form that
posted to nothing would lose a real customer's details."* The markup is final
so that phase 06 only has to wire it. That reasoning is sound for a private
build — but the preview is now a URL a client is being shown, and a real
visitor cannot tell a styled field from a working one. Until phase 06 lands,
every lead this page attracts is lost silently.

**Issue 5.2 — no photographs anywhere.** *Severity: high (conversion).*

Zero `<img>` elements on the homepage and on a service page. Every image slot
draws one of nine CSS placeholder frames (`Placeholder::forSlug`, picked by
CRC32 of the slug so a card keeps the same frame between requests and
locales). The mechanism is deliberate and good; it is simply holding nothing.

A finishing company sells on photographs. This is the highest-value content
gap on the site, and it needs the company's own images — see §9.

**Issue 5.3 — the sticky Call / WhatsApp bar never renders.** *Severity: medium.*

`x-site.contact-bar` is gated on `@if ($chrome->phoneHref() || $chrome->whatsappHref())`
and both are empty, so the bar below 760px is absent and there is not one
`tel:` or `wa.me` link on the site. Correct behaviour — the brand rules forbid
inventing a phone number — with an empty setting behind it.

## 6. SEO

**What is right:** canonical on every page; `hreflang` `ar-EG` / `en` /
`x-default` emitted only when the pair really exists; one H1 per page;
server-rendered content that does not depend on JS; `BreadcrumbList` sitewide;
`Service` + `HomeAndConstructionBusiness` on service pages; `FAQPage` where
FAQs exist; `BlogPosting` on articles; sitemap index plus seven per-type
sitemaps, all of which serve; a slug change auto-creates a 301.

**All 47 internal links checked — every one returns 200.** No broken links,
no redirect chains found.

**Issue 6.1 — the site has no identity.** *Severity: critical (SEO).*

The title tag reads `… — اسم الشركة`. There is **no `Organization`,
`LocalBusiness` or `WebSite` JSON-LD on the homepage** — only `FAQPage`.

Root cause is not the code. `BusinessSchema::organization()` returns `[]` when
the company name is blank, with the comment *"No name, no Organization."* The
homepage already asks for the graph (`withBusiness: true`); it is empty
because the settings are. For a business targeting local Egyptian search,
`LocalBusiness` with a real name, phone and area served is among the highest-
value markup available, and it is one form away.

**Issue 6.2 — thin coverage, not thin pages.** *Severity: medium.*

15 services and 25 areas are published, but only **one** service × area
landing page out of a possible 375, no articles and no projects. The engine
that ranks these is built and proven; it has almost nothing to rank.

The publish gate is working as designed and should not be loosened: 300 words
of unique prose, under 60% similarity to every other landing page, and at
least one documented local project. That gate is what keeps this from becoming
a doorway-page farm, and it is the reason only one is live.

## 7. Performance

Measured on the live preview:

| Metric | Value |
| --- | --- |
| TTFB | 0.60 s |
| Total load (HTML) | 0.75 s |
| HTML size | 84 KB, gzipped in transit |
| CSS | 86 KB, one render-blocking file |
| JS | 9 KB, `type="module"` so deferred by default |
| Fonts | self-hosted woff2, subset, 3 preloaded |

No render-blocking JavaScript. No images to optimise, because there are none.
Config, routes and views are cached on the server; OPcache is on.

**Nothing here needs fixing yet.** The one thing worth watching is the single
86 KB CSS file, which will matter for mobile LCP once real images compete for
bandwidth. Revisit it in phase 08 with field data rather than guessing now.

## 8. Security

**Issue 8.1 — response headers are missing.** *Severity: medium.*

The live preview sends no `Strict-Transport-Security`, `X-Frame-Options`,
`X-Content-Type-Options`, `Referrer-Policy` or `Permissions-Policy`. The only
CSP is Hostinger's `upgrade-insecure-requests`. `x-powered-by: PHP/8.4.29`
advertises the exact patch version.

These belong to phase 08, which is explicitly "security, speed, monitoring".
They are listed here so the phase starts with a checklist rather than a blank
page.

**What is already sound:** `APP_DEBUG=false` and `APP_ENV=production` on the
server; `.env` is `chmod 600` and outside the document root; the application
root is unreachable because `.htaccess` rewrites everything into `public/`;
HTTPS is forced; roles and permissions run through `spatie/laravel-permission`
with a panel-access gate; no secrets are committed.

**No authenticated surface exists to attack yet** beyond `/admin`, because
there are no public write endpoints at all.

## 9. What is missing, as business capability

In priority order, with the phase that already owns each:

1. **Lead capture and a CRM** — the quote form, site-visit booking, a lead
   pipeline, and GA4 `generate_lead` after the row commits. **Phase 06.**
2. **Cost calculator and a prices page** — the qualifier that turns a reader
   into a quote request. **Phase 07.**
3. **Production hardening** — security headers, Core Web Vitals against field
   data, monitoring, backups. **Phase 08.**
4. **Real content** — photographs, projects, articles, testimonials. Not a
   phase; a standing editorial job that starts now.

## 10. Data needed from you

None of this can be invented — the brand rules forbid fabricating a name, a
phone number, a project or a review, and I will not work around that.

**Blocking the biggest SEO and conversion wins:**

1. Company name, Arabic and English, as it should appear.
2. Legal name, if it differs.
3. Phone number for calls, and the WhatsApp number if different.
4. Public email.
5. Office address, or an explicit "we are service-area only, no walk-in
   address" — that choice changes which schema is correct.
6. Working hours.
7. Social profile URLs, for `sameAs`.
8. Commercial register / tax number, if they should appear in the footer.

**Blocking real content:**

9. Photographs of completed work, ideally before / during / after for the same
   unit, with the area and service each belongs to.
10. For each project: area, property type, size in m², finishing level,
    duration, services carried out.
11. Written customer consent for any testimonial, since nothing renders
    without both approval and a recorded consent date.

**Needed before phase 06:**

12. Who receives a new lead, and how (email, WhatsApp, panel only).
13. GA4 measurement ID and Google Search Console access.
14. The real intake questions for the quote form, if they differ from the
    seven-step flow in the design kit.

## 11. Corrections made during this audit

- `resources/views/components/lead/form.blade.php` said the lead pipeline was
  "phase 04". It is phase 06 (`docs/phases/06-crm-leads.md`). A developer
  reading that comment would have looked for the work in the wrong place.
- `resources/views/components/ui/cta-banner.blade.php` carried the same wrong
  phase number, and also claimed the quote form "is rendered only when a
  destination exists". **There is no such gate** — `<x-lead.form>` is rendered
  unconditionally, which is why the form is live on the preview right now. The
  claim contradicted `x-lead.form`'s own comment. The comment now describes
  what the code actually does and points at §5.1; no gate was added, because
  whether that form should keep rendering on a page a client is viewing is a
  product decision, not a typo.

Other references to "phase 04" across `catalog` and the views were checked and
left alone: they describe the SEO engine and the service × area landing pages,
which really are phase 04, and which really are built.

Nothing else was changed. Every other finding above either needs your data, or
belongs to a phase with its own brief.
