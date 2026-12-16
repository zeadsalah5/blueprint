# Design kit — "Architectural Modern"

The approved UI/UX for the public website. The live, interactive version (all pages in
Arabic + English at 1440 / 1280 / 768 / 390 / 360) is the Claude Design artifact:
https://claude.ai/artifact/VT6s3wgdXRVgWfzAqLxVxL

This folder holds the HTML source of the boards so Claude Code can read exact markup,
CSS values and copy. Files depend on a design runtime (`support.js`) that is not included,
so open them for their source, not as finished pages. When a value here disagrees with
`resources/css/tokens.css`, the tokens file wins.

**Reading a board.** Each one carries three things, and none of them is obvious from the
rendered page, which looks empty: its real CSS in a `<style>` block, its markup as a
`{{…}}` template using `<sc-if>` and `<sc-for>`, and a `<script type="text/x-dc">` data
block declaring `I` (Lucide path data), `C` (chrome copy) and `P` (page copy) — **`C` and
`P` each hold both `ar` and `en`**. That is where phase 03 took the copy and the icon set
from, rather than retyping either (ADR 34).

**Desktop and mobile are one file.** `pages-desktop-ar/X.html` and `pages-mobile-ar/X.html`
differ only in the preview width; the responsiveness is in the CSS, at 1180px and 760px.
"Mobile is its own composition" means the layout genuinely changes at those widths, not
that there is a second template to build (ADR 36).

## Folders

| Folder | What it holds | Use it for |
| --- | --- | --- |
| `foundations/` | Brand, logos, colour, type, spacing/grid, buttons & forms | Tokens, base components, tone of voice |
| `pages-desktop-ar/` | 15 page templates, Arabic, 1440px | Layout, sections, copy, component order |
| `pages-mobile-ar/` | Same 15 templates at 390px + drawer and filter-sheet states | Real mobile compositions (not scaled desktop) |
| `specs/` | Component libraries, CMS states, error states, implementation notes | Blade component names, Filament data, edge cases |

English variants, 1280/768/360 widths, empty/loading/error states and the lightbox exist in
the live artifact; check it when a template needs them.

## Brand rules (from foundations/01-Brand)

- Positioning: architecture-led finishing for every budget. Precise, warm, honest, approachable.
- Proof over promise: real photos, written scopes, no invented numbers. Unknown facts stay
  visible placeholders; a stat with no value is hidden, never faked.
- Colour comes from materials. Green = action. Canvas #F5F3EE is the page ground; white is for
  cards and inputs. Charcoal for 1–2 bands per page. Clay is ~2% (lines, numbers, focus).
- No gradients, glows, stock or AI images presented as company work.
- Fonts: IBM Plex Sans Arabic (Arabic, fallback Alexandria) + Manrope (Latin). Self-host,
  subset, preload 400/700. Western digits by default.
- Icons: Lucide only, stroke 1.75. Directional icons flip in RTL.

## Templates → routes → Blade → data

Routing decision: Arabic is the default locale served at the root (`/services/...`) and English
under `/en/...`. The design spec shows `/{locale}/...`; implement it as Arabic-at-root + `/en`
prefix, with hreflang pairs only when both translations are published.

Slug decision (ADR 26): **one shared Latin slug per record, not one per locale.** Both languages
use the same path segment — `/areas/maadi` and `/en/areas/maadi` — which allows a real unique
index and keeps redirects to one row per change.

| Template | Route | Main Blade components | Data (Filament) | Schema |
| --- | --- | --- | --- | --- |
| Home | `/` | x-site.header, x-site.mega-menu, x-site.mobile-drawer, x-home.hero, x-home.scope-strip, x-ui.stat, x-service.card (variants), x-home.about, x-project.card, x-home.why-item, x-level.card, x-process.timeline, x-area.group-card, x-testimonial.card, x-ui.faq, x-lead.form (compact), x-site.footer, x-site.contact-bar | HomepageSettings (spatie/laravel-settings) + Services, Projects (featured), Levels, Process steps, Areas, Testimonials, FAQs | Organization, LocalBusiness/HomeAndConstructionBusiness, FAQPage |
| Services | `/services` | x-service.category-section, x-service.card, x-service.row, x-service.feature-grid | ServiceCategory, Service (featured, sort, card variant) | ItemList, BreadcrumbList |
| Service detail | `/services/{slug}` | x-service.timeline, x-service.material, x-level.card (selectable), x-service.carousel, x-ui.faq, quote form `#quote` | Service + Builder blocks (overview, included, stages, materials, levels, FAQs, related) | Service, FAQPage, BreadcrumbList |
| Areas | `/areas` | x-area.region, x-area.card, x-area.nav, x-ui.breadcrumb | Areas tree (active only) | ItemList, BreadcrumbList |
| Area detail | `/areas/{slug}` | x-area.service-list, x-area.related | Area + intro, local notes, property types, enabled services, local FAQs | Place/LocalBusiness areaServed, FAQPage |
| Service + Area | `/services/{service}/{area}` | service + area components, pre-filled quote form | LandingPage (service_id, area_id), publish gate | Service (areaServed), FAQPage |
| Projects | `/projects?type&loc&level&service&page` | x-project.filters, x-project.card, x-project.featured | Projects index; Livewire filters in query string | CollectionPage, BreadcrumbList |
| Project case study | `/projects/{slug}` | x-project.gallery (stage tabs), x-project.before-after, x-project.info-panel, lightbox | Project + images (stage before/during/after, alt/caption per locale) | CreativeWork, ImageGallery |
| Blog | `/blog` | x-blog.featured, x-blog.card, x-blog.category-card | Posts, categories | Blog, BreadcrumbList |
| Blog category | `/blog/category/{slug}` | x-blog.card | BlogCategory | CollectionPage |
| Article | `/blog/{slug}` | x-blog.meta, x-blog.toc, x-blog.figure, x-blog.table, x-blog.quote, x-blog.callout, x-blog.inline-cta, x-blog.author, x-blog.related | Post (body = Builder JSON blocks; TOC from h2/h3 server-side), Author | BlogPosting, BreadcrumbList, FAQPage if FAQ block |
| Contact | `/contact` | contact cards (render only when value exists), x-form.phone-input, x-form.error-summary | CompanySettings | ContactPage |
| Quote wizard | `/request-quote` | x-lead.wizard, x-lead.option-card, x-lead.location-select, x-lead.budget-select, x-form.file-upload, x-lead.review | QuoteFormSettings (services, budget ranges, start-time options, required toggles, upload limits) → Lead | noindex not needed; no schema |
| Thank you | `/thank-you` (signed one-time token) | x-ui.success | Lead reference after DB commit | noindex |
| Search | `/search` | grouped results, type tabs, suggestions | Laravel Scout across services, projects, posts, areas (per locale) | noindex |

## Behaviour that must survive implementation

- Header sticky, compacts 80 → 68px after 24px scroll; full nav from 1180px, drawer below.
- Sticky mobile contact bar (Call · WhatsApp · Quote) below 760px; on the quote page the wizard
  footer becomes the sticky element instead.
- Quote wizard: 7 steps (Property, Services, Location, Details, Files, Contact, Review). Next
  validates only the current step; data is never lost; server 422 errors map to the same fields.
- Egyptian mobile validation `01[0125]xxxxxxxx`; +20 prefix kept LTR.
- Uploads: PDF/JPG/PNG/WEBP, 10 MB, per-file progress, retry, virus scan.
- Optional CMS sections collapse when empty (no heading without content). Area pages need at
  least one active service to publish. Related-projects fallback: 3 latest in same category,
  else a CTA block.
- No carousel library (CSS scroll-snap); no map API on the homepage; CSS ≈ 30 KB target.
- `prefers-reduced-motion`: all animation off; content never hidden behind animation.
- Error copy says what to do, never shows codes, always offers WhatsApp/call as a fallback.

## Not designed yet (design before the matching phase)

| Screen | Needed by phase |
| --- | --- |
| Admin (Filament) theme: dashboard, CRM kanban, lead detail, SEO tab | 6 (theme via tokens.css admin scale) |
| Cost calculator + /prices page | 7 |
| About page, author page, 404 / 500 pages, legal pages | 8 |
| Digital quotation page `/q/{ulid}` + contract signing | 9 |
| Client portal `/portal` and field app `/field` | 10 |
| Warranty certificate + verification page | 12 |

## Content still needed from the company

Company name, phone & WhatsApp, email, working hours, verified statistics, company intro,
real project photos and data, approved client reviews (with consent), warranty terms,
social links, active service areas.
