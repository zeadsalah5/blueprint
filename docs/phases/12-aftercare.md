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

- [x] QR on the PDF opens the correct verification page
- [x] A request on an expired item is marked paid, not covered
- [x] Review request is sent once per project

## Notes

**Built 2026-12-26.** Behind `aftercare` (the portal and the customer's emails) and `review-requests`, both off. The page the QR opens always works: the paper is in the customer's hand.

- **Nothing is invented.** Warranty templates, periodic checks and the review link start empty. Without a template a project is still handed over, with no certificate.
- **The certificate** is drafted at the handover and issued by an administrator. Every item runs from the handover day, and its last day counts, in Cairo. An issued one is cancelled with a reason and issued again, never edited, and its old code then says so.
- **The public page** names the certificate, its state and its items, and nobody's home.
- **Covered or paid** comes from the item chosen and the day it was asked. The office may overrule it with a reason the customer reads. Nobody is sent for a paid repair before the customer agrees to its price.
- **Visits** are closed by the supervisor in `/field`, with or without a connection, or by the office. An unsolved one sends the request back to wait for a date.
- **The review request** goes to every customer, once a project, with nothing in return: Google forbids both choosing the happy ones and rewarding a review. None goes out more than 30 days after a handover.
- **Who:** administrators issue and cancel; a project manager runs the maintenance of their own projects, price included; sales managers and finance look.
- **Portal photos** are made smaller on the phone before they are sent, transfer pictures too.

**Checked** in a hidden browser at 390 px: a certificate issued in the panel reached an open portal with no reload; the customer sent a request with a photo and agreed to a price; the supervisor closed the visit with no connection, and it arrived with its photos once there was one. A test reads the QR code back from its own image and opens the page.

**Open:**

- The company's own items, lengths and exclusions, and a lawyer's look at them.
- **Issue no real certificate from the preview.** The code holds the site's address, and paper cannot be corrected. Wait for the final domain.
- The Google review link, and the periodic checks the company really offers.
- A real sending mailbox, before the portal can open.
- Design review of the certificate, the public page and the new screens.
- Not tried on a real phone, or by scanning a printed certificate.
- Out of scope: collecting the price of a repair, WhatsApp and SMS (13), yearly maintenance contracts.

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-12: warranty and maintenance`
