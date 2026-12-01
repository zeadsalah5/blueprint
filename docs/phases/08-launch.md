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
- [ ] A backup restore was tested and documented
- [ ] Core Web Vitals pass on mobile for home, service and landing pages
- [ ] About page and author page render from CMS data and were design-reviewed
- [ ] docs/runbook.md exists

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-08: production launch`
