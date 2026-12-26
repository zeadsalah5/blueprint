# Phase 13 — Notifications and price index

> **الإشعارات ومؤشر الأسعار** — رسائل واتساب تلقائية في كل خطوة، وصفحة مؤشر أسعار شهري.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 12. WhatsApp Business Cloud API access with approved templates.

**References:** `docs/blueprint.md` sections 2 and 5.

## Task

1. Channels: mail, database, WhatsApp Business Cloud API (template messages, delivery webhooks), SMS fallback. Templates editable in admin with variables. Per-customer channel preferences.
2. Wire events: lead created, visit booked / reminder, quotation sent / viewed, contract signed, daily report posted, change order pending, invoice due, maintenance updates.
3. Price index: monthly job that snapshots average m² price per level and area from accepted quotations (minimum sample size, outliers removed) into `price_index_snapshots`; public page with chart and history, Dataset schema, and an embeddable widget.

## Acceptance criteria

The owner chose **email only** on 2026-12-26: no WhatsApp API and no SMS (ADR 153). The first two criteria were reworded for that.

- [x] Each listed event sends the right template, by email and in the portal, or in the portal alone where the customer chose so
- [x] A failed email is logged with its reason and can be sent again
- [x] Price index never publishes a figure below the minimum sample size

## Notes

**Built 2026-12-26.** Behind `customer-messages` (the new emails and the portal's list) and `price-index`, both off. Emails that existed before this phase go on whatever the first one says.

**Messages**

- Every email to a customer, 22 kinds, goes through `CustomerMessages` and has words the administrators can edit, in both languages, with a preview and a way back to the original. A template with an unknown word, or without a required one, is refused when it is saved.
- Sign-in and signing codes are outside all of this: never edited, logged or sent again.
- A customer may stop two emails only: the daily site report and the periodic checks. Money, approvals and visits always go.
- **Sent** in the log means the mail server took it, not that anybody read it. Without a real mailbox the log says failed, and why. Rows are deleted after 180 days, and what they hold is encrypted.
- New: the customer hears that a request arrived, and once an evening (19:00) that their site reported. The panel's bell also rings for a quotation opened for the first time, and for everything staff already got by email.
- The 19:00 summary was our proposal: the owner has not confirmed it.

**Price index**

- A quotation now holds the unit's size, its level, and whether it is for the whole unit. Only accepted, whole-unit offers count.
- Price per metre is the accepted total before tax over the size. Six months, one offer a customer, far-off ones removed (Tukey), at least 10 left, rounded to EGP 50. An area with fewer borrows the nearest wider area that has enough and says so.
- Below the minimum neither the figure nor the count is stored, so it cannot leak into the page, the widget or the schema.
- With no figure for the latest month there is no page: 404, and out of the sitemap and `llms.txt`.
- `/embed/price-index` is the only page other sites may frame. No script, no cookie, `noindex`.

**Checked** in a hidden browser at 390 and 1280 px with made-up local data: the portal's bell, list and settings; the template editor, its preview and the log; the index in both languages; the widget inside a page from another origin, and the full page refused there.

**Open:**

- **A real sending mailbox.** Email is now the only way out of the site, so without it no customer hears anything.
- The owner's reading of the message words, and of the 19:00 summary.
- Design review of the index page, the widget and the portal's two pages: no board covers them.
- The index stays hidden until 10 accepted whole-unit offers of one level exist.
- Not tried in a real mailbox or on a real phone.

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-13: notifications and price index`
