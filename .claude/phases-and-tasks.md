# "Tazkartak" — Build Plan Index

This is an **index only**. The detailed, per-phase task lists live in `.claude/tasks/` so a build
session loads just the one phase file it needs (plus the shared `handoff-brief.md`) instead of a
single large file. Work one phase at a time, top to bottom.

## Shared context (load alongside the active phase file)
- `handoff-brief.md` — project identity, design system ("Majestic Pulse"), bilingual (AR/EN) and
  multi-country rules, core business logic, unified header/footer.
- Root `CLAUDE.md` (created in Phase 0) — locked conventions: Money-as-minor-units, `CountryContext`,
  bilingual `lang/ar`+`lang/en`, single-source sector codes, private PDF disk, Livewire/Blade.

## Phases
- [Phase 0 — Project Setup](tasks/phase-0-setup.md)
- [Phase 1 — Data Model & Multi-Country Foundation](tasks/phase-1-data-model.md)
- [Phase 2 — Auth & Account Screens](tasks/phase-2-auth.md)
- [Phase 3 — Browsing: Home, Category, Search](tasks/phase-3-browsing.md)
- [Phase 4 — Event Detail & Interactive Seat Map](tasks/phase-4-event-seatmap.md)
- [Phase 5 — Sell Flow](tasks/phase-5-sell-flow.md)
- [Phase 6 — Checkout, Payment & Escrow](tasks/phase-6-checkout-escrow.md)
- [Phase A — Admin Panel (internal staff)](tasks/phase-a-admin.md) — **theme decision gate; runs after Phase 6**
- [Phase 7 — Trust & Static Pages](tasks/phase-7-trust-pages.md)
- [Phase 8 — Multi-Country Rollout Readiness](tasks/phase-8-multicountry.md)
- [Phase 9 — Polish & QA](tasks/phase-9-polish-qa.md)

## Usage-limit discipline
- Prefer finishing a whole task (not a partial one) before stopping.
- After each completed task, make a small commit so partial progress is never lost.
- If a limit is reached mid-task, leave a one-line `<!-- stopped here: ... -->` note under that task
  **in its phase file**, describing exact state, so resuming doesn't require re-deriving context.
- Don't start a new phase with less context budget than its first task needs — finish the current
  phase's checkpoint first.
- Keep each phase file's checkboxes updated as the live source of truth for progress.
