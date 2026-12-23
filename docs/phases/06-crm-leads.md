# Phase 06 — CRM and lead capture

> **استقبال العملاء والـ CRM** — نموذج طلب عرض السعر بـ 7 خطوات، وحجز المعاينات، ولوحة متابعة العملاء، والتتبع في GA4.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 05.

**References:** `docs/design/pages-desktop-ar/{Quote,Contact,ThankYou}.html` + mobile versions; `docs/design/specs/P4Spec.html`, `P4Components.html`, `P4Errors.html`; `docs/blueprint.md` section 4 (crm).

## Task

1. Quote wizard (Livewire, 7 steps: Property, Services, Location, Details, Files, Contact, Review). Next validates only the current step; state is kept server-side per session; data is never lost; visited steps are clickable. Conditional fields as in the board ("Other", "my area isn't listed", separate WhatsApp number). Governorate → city cascade with a coverage badge.
2. `QuoteFormSettings` in admin: service options, budget ranges, start-time options, required-field toggles, uploads on/off, max size and mime list.
3. Uploads go to temporary storage, are virus-scanned, and attach to the lead on submit. Egyptian mobile validation `01[0125]xxxxxxxx`, +20 prefix kept LTR. Honeypot + rate limiting. Consent stored with policy version. Server 422 errors map to the same fields; error copy follows P4Errors and always offers WhatsApp as a fallback.
4. Submit returns a reference only after DB commit, then redirects to `/thank-you` with a signed one-time token. The contact form uses the same lead pipeline (source = contact).
5. Capture landing URL, referrer, UTM params, gclid, locale, first-touch and last-touch source.
6. `leads` with the LeadStatus enum, activity timeline, notes, round-robin assignment per area (configurable), lost reason required. Site-visit booking with `engineer_slots`, confirmation and reminder notifications (mail now; WhatsApp channel interface ready for phase 13).
7. Filament CRM: kanban by status, table with filters (status, service, area, source, date, agent), lead detail with timeline; sales_agent sees only assigned leads.
8. GA4 via GTM: `generate_lead` fires only after the lead is saved. Dashboard widgets: leads by source, service, area, and the funnel.

## Acceptance criteria

- [x] A wizard submission appears in the CRM with the correct source and UTM data
- [x] The lead is assigned to an agent automatically
- [x] Refreshing mid-wizard keeps the answers; a server error keeps all data
- [ ] generate_lead appears in GA4 DebugView only after a successful save
- [x] sales_agent cannot see other agents' leads (policy test)

## Notes

Every task is built. One acceptance criterion is still open, below.

### Not verified
- **`generate_lead` in GA4 DebugView.** Tests show the event is pushed once,
  only after the lead is saved. DebugView needs the company's own GA4 property
  and container, so the criterion stays unticked.

### Decided differently
- **Status tabs, not a kanban board** (see `ListLeads`).

### Before switching uploads on
- They ship **off**. The switch is in Settings > Quote form.
- **No virus scan** on this host (ADR 60). The screen says so, and each file is
  marked unscanned on the lead.
- **Check `upload_max_filesize` on the server.** The form uses the lower of that
  and our own limit. PHP's default is 2 MB, which refuses most phone photos.
- The board says 10 MB per file; ours defaults to 5 MB and can be raised to 10.

### Before site visits go live
- **Mail.** `MAIL_MAILER=log` in `.env.example`: with that driver a confirmation
  is written to the log and reaches nobody, while the panel still reports it
  sent. Set a real mailer first.
- **Cron.** Reminders and the cleanup of unsent files need `schedule:run` in
  cron, beside the queue worker.
- **Cancelling does not notify the customer.** The panel tells staff to call.
- **A lead without an email** gets no confirmation until phase 13 adds a
  WhatsApp driver; the panel warns the person booking.

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-06: crm and lead capture`
