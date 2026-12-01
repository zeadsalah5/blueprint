# Phase 07 — Pricing and cost calculator

> **الحاسبة الذكية وصفحة الأسعار** — حاسبة تكلفة تجيب عملاء مؤهلين، وصفحة أسعار بتتحدث من لوحة التحكم.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 06. Design for the calculator and /prices page (not in the kit yet: build from tokens and existing components, then ask for a design review).

**References:** `docs/blueprint.md` sections 2 and 4 (pricing).

## Task

1. `price_rules` per service × finishing level × unit (m², room, point, linear m) with `effective_from` dates; price history kept.
2. `estimate_templates`: which items apply per property type (apartment, villa, office, shop, clinic).
3. Public calculator (Livewire, 4 steps): property type, area m², rooms/bathrooms, level, optional extras. Shows a range (min–max) per section, never one falsely precise number.
4. To see the detailed breakdown the visitor enters name + phone → creates a lead (source = calculator) and a saved `estimate`; a branded Arabic PDF is sent by email and linked in the CRM. Render it through the `PdfRenderer` contract (ADR 22/24) with the mPDF driver — `spatie/laravel-pdf` cannot run on this host.
5. `/prices` page rendered from `price_rules` with a last-updated date, an answer-first intro paragraph, Dataset + FAQ schema.
6. All figures editable only by admin / sales_manager; every change logged.

## Acceptance criteria

- [ ] Changing a price in admin updates the calculator and /prices immediately
- [ ] Calculator leads show the saved estimate in the CRM
- [ ] Arabic PDF renders correctly (shaping, RTL, numbers)
- [ ] Price history is kept when a rule changes

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-07: pricing and calculator`
