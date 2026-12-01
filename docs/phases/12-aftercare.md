# Phase 12 — Warranty and maintenance

> **الضمان والصيانة** — شهادة ضمان رقمية بـ QR، وطلبات صيانة من البوابة، وطلب تقييم تلقائي بعد التسليم.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 11. Design for the warranty certificate and verification page.

**References:** `docs/blueprint.md` sections 2 and 4 (aftercare).

## Task

1. On handover generate a warranty certificate per project (items, duration per item type) as a PDF with a QR code to a public verification page `/warranty/{ulid}` (noindex). Render through the `PdfRenderer` contract (mPDF driver, ADR 22).
2. Customers open maintenance requests from the portal (category, photos, urgency); covered vs paid decided by warranty items; schedule a visit; close with photos.
3. Periodic maintenance reminders (e.g. yearly checks) as an upsell.
4. After handover send an automatic Google review request with the Business Profile review link.

## Acceptance criteria

- [ ] QR on the PDF opens the correct verification page
- [ ] A request on an expired item is marked paid, not covered
- [ ] Review request is sent once per project

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-12: warranty and maintenance`
