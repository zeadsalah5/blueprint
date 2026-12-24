# Phase 08 — Production launch

> **الإطلاق** — الأمان والسرعة والمراقبة والنشر. بعد المرحلة دي الموقع لايف وبيجيب عملاء.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 07, a domain, a server or Laravel Cloud account, Google Search Console and GA4 access.

**References:** `docs/blueprint.md` sections 3 and 5.

## Task

1. Security: security headers and CSP, 2FA on all staff panels, rate limits, upload validation, `.env` audit, dependency audit.
2. Backups: daily DB + media to off-site storage with spatie/laravel-backup; perform and document a restore test.
3. Performance: route/config/view/event cache, OPcache, Redis cache for catalog queries with tag invalidation on ContentPublished, Cloudflare in front, R2 for media.
4. Monitoring: Nightwatch or Sentry, Pulse, protected Horizon dashboard, uptime checks, error alerts.
5. Deployment: Forge (or Laravel Cloud) zero-downtime deploys from `main` via GitHub Actions, separate staging environment.
6. Remaining pages with no design board — build them from `resources/css/tokens.css` and the existing components, then ask for a design review before polishing: about page, author profile page (`/authors/{slug}`, moved from phase 05), 404 and 500 pages in the brand style, legal pages (privacy, terms).
7. Final SEO audit: crawl the site, fix broken links, verify sitemaps, canonical, schema and Core Web Vitals on mobile.
8. Write `docs/runbook.md`: deploy, rollback, restore, rotate keys, add an admin user.

## Acceptance criteria

- [ ] Site is live on HTTPS with staging separate from production
- [ ] Search Console verified and sitemaps submitted; GA4 receiving events
- [x] A backup restore was tested and documented
- [ ] Core Web Vitals pass on mobile for home, service and landing pages
- [ ] About page and author page render from CMS data and were design-reviewed
- [x] docs/runbook.md exists

## Notes

**The site is not launched.** Everything that could be built without the
company's accounts is built.

### Waiting on the owner
- **A domain, and somewhere to put the site.** The hosting plan allows three
  sites and all three are used, so there is no room for production beside the
  preview.
- **Search Console, GA4 and GTM** access.
- **A mail service.** Until then no confirmation, estimate or alert is delivered.
- **An off-site bucket** for backups. On the same server they do not protect
  against losing it.
- **Company details**, and the text of the about page.
- **A summary for each service and an introduction for each area.** All 15 services
  and the areas were seeded without one, so their pages have no description for
  a search engine to show. The panel has the fields.
- **A lawyer's review** of the privacy and terms drafts. They hold `[gaps]` only
  the company can fill, and cannot be published until those are gone.
- **A design review** of the about, author and error pages. The first two render
  from the panel; the criterion stays open until they have been looked at.

### Changed from the task, for this host
- Redis, Horizon, Forge and `spatie/laravel-backup` cannot run here (ADR 18-23).
- No catalogue cache, Pulse or Nightwatch: see the decision log.
- Deploys show a maintenance page for under a minute. See the runbook.

### Before launch
- Settings are listed at the end of `docs/runbook.md`.
- **Core Web Vitals** have to be measured on the real domain with real photos.

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-08: production launch`
