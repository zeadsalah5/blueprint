# Phase 15 — Expansion

> **التوسع** — النسخة الإنجليزية، وبرنامج الإحالة، والـ API لتطبيق موبايل، والفروع.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** Phase 14.

**References:** `docs/blueprint.md` section 7; English boards in the live design.

## Task

1. English version: translate content, enable `/en/` routes, hreflang, separate sitemaps; English boards from the live design.
2. Referral program: referral code per customer, tracked through leads to `won`, rewards ledger.
3. Public JSON:API (Sanctum) documented with OpenAPI for a future mobile app.
4. Multi-branch: branch scoping on leads, projects and staff when a new city office opens.

## Acceptance criteria

- [ ] English pages published with correct hreflang pairs
- [ ] A referred lead that is won credits the referrer
- [ ] OpenAPI docs generated and versioned

## When you finish
1. Run `composer test`, `composer analyse` and `vendor/bin/pint` — all must pass.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `phase-15: expansion`
