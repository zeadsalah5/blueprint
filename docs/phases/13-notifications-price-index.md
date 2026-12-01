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

- [ ] Each listed event sends the right template on the customer's preferred channel
- [ ] Failed WhatsApp deliveries fall back to SMS and are logged
- [ ] Price index never publishes a figure below the minimum sample size

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-13: notifications and price index`
