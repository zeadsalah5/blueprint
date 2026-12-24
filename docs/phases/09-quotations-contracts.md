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

- [x] Customer can open the quotation on mobile, switch a material option and see the total change
- [x] Accept + sign creates the customer and project automatically
- [x] Every sent version is preserved and viewable

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-09: quotations and contracts`

## Notes

Decided with the owner, against the text above (ADR 119 to 128): the code goes by email and not by phone; the deal is won on signing and not on acceptance; the link itself does not expire, the offer does.

**The feature is off** behind the `digital-quotations` flag. The panel refuses to switch it on without a contract text, a payment schedule that adds up to 100% and a mailer that really sends.

Needed from the owner before customers see it:

- The contract text and the warranty terms. None were written: the panel holds a template with variables.
- The usual payment schedule.
- A mailbox to send from. The preview site only logs mail, so no code would arrive.
- A lawyer's opinion on whether a drawn signature with an emailed code is enough (ADR 123).

Left for later phases: work stages and the customer portal (10), collecting the payments (11), WhatsApp and SMS (13). `projects` holds the minimum a signed contract needs.
