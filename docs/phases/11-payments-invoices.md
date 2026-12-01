# Phase 11 — Payments and invoices

> **الدفعات والفواتير** — دفع أونلاين للدفعات، وفواتير، ورصيد واضح للعميل.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 10. A Paymob merchant account (sandbox keys first).

**References:** `docs/blueprint.md` section 4 (projects).

## Task

1. `payment_milestones` linked to phases; an invoice is issued when a milestone is due.
2. Online payment through a `PaymentGateway` contract with a Paymob driver first (Fawry later); webhooks verified and idempotent; manual payments (cash / transfer) recorded by the finance role.
3. Customer sees balance, paid, due and receipts in the portal. Overdue reminders.
4. Keep invoice data structured (not just PDFs) to be ready for Egyptian e-invoicing (ETA) later.

## Acceptance criteria

- [ ] Sandbox payment marks the milestone paid via webhook
- [ ] Replaying the same webhook does not double-count
- [ ] Portal balance matches the ledger (test)

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-11: payments and invoices`
