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

- [ ] Photos uploaded in /field appear in /portal in real time
- [ ] Extra work cannot be marked executed without customer approval
- [ ] Field uploads survive a lost connection and resume

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-10: client portal and field app`
