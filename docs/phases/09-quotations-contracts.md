# Phase 09 — Digital quotations and contracts

> **عروض الأسعار الرقمية والعقود** — عرض سعر تفاعلي يوافق عليه العميل ويوقّعه أونلاين، والمشروع يتعمل لوحده.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 08. Design for the quotation page and contract signing.

**References:** `docs/blueprint.md` sections 2 and 4 (sales).

## Task

1. `quotations` created from a site visit: sections (rooms/areas) > items (service, material, qty, unit, unit price, level) with optional alternatives (`quotation_options`) the customer can toggle; totals recalculated live. Every edit after sending creates a new version.
2. Public signed URL `/q/{ulid}` (noindex, expiring): interactive quotation page; accept / reject with reason / request changes; download PDF. Views and time-on-page tracked.
3. `contracts` from an accepted quotation: template with variables, payment milestones table, e-signature (typed name + drawn signature + OTP to phone), signed PDF archived.
4. Accepting a quotation moves the lead to `won` and creates customer + project (event-driven).

## Acceptance criteria

- [ ] Customer can open the quotation on mobile, switch a material option and see the total change
- [ ] Accept + sign creates the customer and project automatically
- [ ] Every sent version is preserved and viewable

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-09: quotations and contracts`
