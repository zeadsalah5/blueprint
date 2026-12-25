# Phase 10 — Client portal and field app

> **بوابة العميل وتطبيق المشرف** — العميل يتابع مشروعه بالصور يوم بيوم، والمشرف يرفع التقرير اليومي من الموبايل.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 09. Design for /portal and /field.

**References:** `docs/blueprint.md` sections 2 and 4 (projects).

## Task

1. `projects` with phases (template per property type: demolition, plumbing, electrical, plaster, flooring, painting, carpentry, finishing touches, handover), tasks, planned vs actual dates.
2. `/field` (PWA, mobile UI): supervisor checks in on site, posts a daily report with photos, progress % per phase, issues and material requests. Works on weak connections (queued upload).
3. `/portal`: customer login by phone OTP; project timeline, daily photo feed, phase progress, documents (quotation, contract, invoices), change orders to approve/reject, message thread with the project manager. Updates arrive through the `RealtimeChannel` contract (ADR 21/24); on shared hosting its driver polls on an interval, since Reverb needs a long-running process. Design the UI so the transport can be swapped without touching components.
4. `change_orders`: any extra work needs customer approval in the portal before execution; approved amounts update the contract total and milestones.

## Acceptance criteria

- [x] Photos uploaded in /field appear in /portal in real time
- [x] Extra work cannot be marked executed without customer approval
- [x] Field uploads survive a lost connection and resume

## Notes

**Part A, built before phase 09 landed (2026-12-24).** What does not need the contract or the project tables:

- **Live updates.** `RealtimeChannel` moved from `app` to `core`, with a polling driver on `realtime_events`. The browser asks `/live/{channel}` every 15 seconds and stops while the page is hidden. A channel is closed until the module that publishes on it says who may listen (`ChannelAccess`). `resources/js/live.js` is the only file that knows the transport.
- **Customer sign-in.** A phone number, then a six-digit code sent to the email on record: ten minutes, five tries, one use, kept as a hash. Nothing in the answer says whether a number is known. The email leaves after the response and never enters the `jobs` table.
- **Field app.** `/field/app` is one page with no framework, so it opens and works offline. Everything is written to the phone first and sent in order; photos are shrunk to 1600 px and lose their GPS position. Each item carries an id made on the phone and `field_submissions` holds the receipt, so a repeat is recorded once.
- **Switches.** `client-portal` and `field-app` are off. Both panels answer 404 until then.

**Part B (2026-12-24).** Projects, the portal's pages, change orders and the admin screens:

- **A project** opens planned when a contract is signed. An administrator starts it with a manager, a supervisor and dates, and its phases are copied from a template edited in the panel.
- **From the site:** check-in (the time, never the place), daily report, phase progress, photos, problems, materials. Problems and materials never reach the customer, nor does their channel.
- **Photos** are on the private disk in two WebP sizes and served by one route that asks who is looking. A manager can hide one.
- **Change orders:** proposed, then approved or refused by the customer in the portal, then executed. Approval adds an addendum and a payment to the contract in the same transaction; what was signed does not change. The new payment is not dated.
- **Switches:** /admin/panels. The portal refuses to open while no real mailer is set.
- **A customer's email** is corrected on the project page, by an administrator. Waiting codes, "remember me" and sessions opened through the old address end with it. The signed contract keeps the address it was signed with.
- **A new message** emails the other side once, until they have read it. The words stay behind the sign-in.

**Checked** in a hidden browser at 390 px: photos sent from /field appeared in an open /portal within ten seconds with no reload; the server was cut after the report and before its three photos, the page closed and reopened, and all three arrived once.

**Open:**

- Not tried on a real phone. An iPhone sends only while the app is open; the screen says how many are waiting.
- A real sending mailbox, before the portal can open.
- The owner's answer: are the nine phases right for every kind of unit?
- Photos take host space for as long as the project exists. How many a day decides when outside storage is needed.
- Invoices join the documents in phase 11.

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-10: client portal and field app`
