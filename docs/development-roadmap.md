# Development roadmap — 2026-12-23

## Read this first

**This project already has a roadmap.** `docs/phases/` holds sixteen phase
briefs (00–15), each with its own tasks, acceptance criteria and references
into the design kit, and `docs/decisions.md` holds 56 ADRs recording why each
choice was made.

The vision described to me on 2026-12-23 maps onto it almost exactly:

| Asked for | Where it lives | State |
| --- | --- | --- |
| Service pages | phases 02–03 | **done** |
| Area and city pages | phases 02–04 | **done** |
| Articles and finishing guides | phase 05 | **done** |
| Real project gallery | phase 05 | **done** (engine built, no content) |
| Lead capture and CRM | **phase 06** | not started |
| Cost calculator | **phase 07** | not started |
| Full SEO system | phase 04 | **done** |
| Lead-source and conversion tracking | **phase 06** (GA4) | not started |

Six of the eight are built. The other two are the next two phases, already
specified.

So this file does **not** invent a parallel plan. It is a priority-ordered view
of what to do next and why, and it defers to the phase briefs for detail. If
the two ever disagree, the phase brief wins.

## Priority 0 — things that need no code

These unblock more value than any phase, and none of them is engineering work.

**0.1 Fill in the company settings.** `/admin/company`, one form.

This single action fixes, at once: the placeholder title on every page; the
absent `Organization`, `LocalBusiness` and `WebSite` JSON-LD; the missing
`tel:` and WhatsApp links; and the sticky contact bar that never renders below
760px. Four of the audit's findings share this one cause. The data needed is
listed in `docs/project-audit.md` §10.

**0.2 Add real photographs.** `/admin/showcase-projects`.

Every image slot on the site currently draws a CSS placeholder frame. A
finishing company sells on before/after photographs, and the gallery, the
before/after slider and the stage tabs are all built and waiting. One properly
documented project also unlocks the service × area landing pages for its area,
because the publish gate requires documented local work.

**0.3 Publish service × area pages as the evidence arrives.**

One of a possible 375 is live. Each needs 300 words of genuinely local prose
and a documented project in that area. The gate is deliberate; the work is
editorial, not technical. These pages are the main organic-search surface of
the whole platform.

## Priority 1 — phase 06, CRM and lead capture

**This is the next engineering phase, and nothing else should jump it.**

The site currently attracts a visitor, shows them a quote form, and drops
whatever they type. Every day the preview is public with real traffic is a day
of lost enquiries. Phase 06 is what makes the site earn anything at all.

Its brief covers the seven-step quote form, site-visit booking, the lead
pipeline in the panel, and GA4 tracking with `generate_lead` firing only after
the lead row commits.

Before it starts, decide one thing (audit §5.1): until the endpoint exists,
should the live preview keep rendering a form that cannot submit? The options
are to build phase 06 now, or to make the CTA point at a phone number instead
— which needs priority 0.1 done first. I did not change this on my own,
because it is a product decision about a page a client is already looking at.

## Priority 2 — phase 07, pricing and the cost calculator

A qualifier, not a toy: it turns a reader into a lead with a budget attached,
and it gives the lead pipeline something to score. Depends on phase 06, by its
own brief.

## Priority 3 — phase 08, production launch

Security, speed, monitoring, deployment. The audit's §8 findings are the
starting checklist:

- `Strict-Transport-Security`, `X-Frame-Options`, `X-Content-Type-Options`,
  `Referrer-Policy`, `Permissions-Policy`, and a real CSP.
- Turn off `expose_php` so the exact PHP patch version is not advertised.
- Core Web Vitals against **field** data, not a lab guess. The single 86 KB
  CSS file is the thing to look at first, once real images are competing for
  mobile bandwidth.
- Backups, uptime monitoring, error reporting.

Phase 08 also owns the `pages` table and the about/contact/terms/privacy pages,
deferred there from phase 05 (ADR 9).

## Later phases, already specified

`09-quotations-contracts`, `10-portal-field-app`, `11-payments-invoices`,
`12-aftercare`, `13-notifications-price-index`, `14-ai`, `15-expansion`.

Each has a brief. None should be opened before phase 08 closes.

## What not to do

Recorded because each of these would be a plausible mistake, and some were
considered and rejected during the audit:

- **Do not loosen the landing-page publish gate** to get more pages live.
  300 words plus a documented local project is what separates this from a
  doorway-page farm, and `docs/design/specs/P3States.html` disagrees with the
  blueprint here — the stricter rule in `docs/blueprint.md` §5 is the one that
  holds (see the phase 05 notes).
- **Do not seed demo projects, articles or testimonials** to make the site look
  populated. Fabricated work, statistics and reviews are forbidden outright by
  `CLAUDE.md`, and a fake project in an area would wrongly unlock that area's
  landing pages.
- **Do not replace the CSS placeholder frames with stock photography.** They are
  honest about being empty; stock images of someone else's work are not.
- **Do not redesign.** The public site is built from the design boards in
  `docs/design/`, and the audit found no layout defect at either width in
  either locale.
- **Do not add a package that shells out or needs a daemon.** `proc_open` is
  disabled on the host; this is already why there is no Horizon, no Reverb and
  no Meilisearch (ADR 19–21).
- **Do not run `composer update` on the server.** It needs `proc_open`. See
  `docs/deploy.md`.

## Suggested order

1. Company settings filled in — today, no code.
2. First real project photographed and published — unblocks the gallery and
   its area's landing pages.
3. Phase 06: leads and CRM.
4. Editorial: landing pages and articles, continuously, as evidence arrives.
5. Phase 07: calculator.
6. Phase 08: launch hardening, then the real domain.
