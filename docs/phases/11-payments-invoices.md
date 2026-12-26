# Phase 11 — Payments and invoices

> **الدفعات والمطالبات** — مطالبة بكل دفعة، وتسجيل اللي اتدفع كاش أو تحويل، ورصيد واضح للعميل.
>
> **No payment gateway.** The owner cancelled it on 2026-12-26 (ADR 137). The task and the criteria below were changed to match.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 10.

**References:** `docs/blueprint.md` section 4 (projects).

## Task

1. `payment_milestones` linked to phases; when its phase is done a payment is ready, and finance issues a payment request for it.
2. Payments (cash, transfer, InstaPay, cheque) recorded by the finance role. The customer can send a picture of a transfer, which counts only once finance confirms it.
3. Customer sees balance, paid, due and receipts in the portal. Overdue reminders.
4. Keep request data structured (not just PDFs) to be ready for Egyptian e-invoicing (ETA) later.

## Acceptance criteria

- [x] Confirming a transfer picture marks the payment paid (was: a sandbox payment, through a webhook)
- [x] Confirming it again does not double-count (was: replaying the webhook)
- [x] Portal balance matches the ledger (test)

## Notes

**Built 2026-12-26.** Behind `customer-payments`, which is off. Staff can issue and record while it is off, and then nothing reaches a customer.

- **The balance** is added up from the rows by `ProjectBalance` and stored nowhere. The portal, the panel and both papers read it.
- **Nothing issued or received is edited or deleted.** A request is cancelled and a payment reversed, with a written reason. The models refuse anything else.
- **Part payments** are taken; more than is left on a request is refused. An entry carries a key, so sent twice it is recorded once.
- **The contract's payments** are copied when it is signed and when extra work is approved. A migration copied those of projects already open. When each is due is only in its name, so finance ties it to a phase, or issues it when they choose.
- **Two papers:** «مطالبة بدفعة», which says it is not a tax invoice, and «إيصال استلام».
- **Transfer pictures** are on the private disk, drawn again from their pixels, and open to their customer, finance and administrators.
- **Reminders** go at 10:00 Cairo on the due day, three days and seven days after, once each. They stop while a picture waits for review.
- **Who:** finance and administrators collect; a project manager sees their own projects' payments and a sales manager all of them, and neither can touch one. Only administrators change where money is sent, and the change is logged.

**Checked** in a hidden browser: finance issued a request and it appeared in an open portal at 390 px in seven seconds with no reload; the customer sent a picture, finance confirmed it, and the balance and the receipt followed in six. That walk also found an account number printed with its groups in reverse order on the request, now fixed and tested.

**Open:**

- The owner's transfer details and usual days to pay, typed in /admin/payment-settings.
- An accountant's opinion on the wording of both papers, and on tax for extra work: its approval states none, so its request shows none.
- A real sending mailbox, before the portal can open.
- Design review of the portal card, the finance page and the papers.
- Out of scope: online payment, the ETA link, refunds, and reminders by WhatsApp or SMS (13).

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-11: payments and invoices`
