# Phase 9 — Polish & QA

> Load this file + `../handoff-brief.md`. Commit after each completed task.

## Tasks
- [ ] Visual QA: every page vs. its Stitch reference (via the `stitch` MCP), unified header/footer
      on every page. Run an **`impeccable` / `ui-ux-pro-max` design-review pass** over the key
      screens (home, event detail + seat map, checkout).
- [ ] Confirm **no leftover Nafath** copy/UI anywhere (Login, Register, Sell, About).
- [ ] **Bilingual audit:** every screen correct in `ar` (RTL) and `en` (LTR); no missing keys in
      either `lang/ar/*` or `lang/en/*`; no hardcoded strings; switcher persists + flips direction
      on every page; dates/numbers/currency format per locale.
- [ ] Responsive check at 375px + desktop (seat map and checkout especially).
- [ ] End-to-end test of the full **buy → sell → escrow → payout** flow in sandbox payment mode.
- [ ] **Seat map — upgrade to Option B (per-venue SVG floorplan).** Phase 4 ships Option A
      (`event_sectors.shape` polygons, generated stadium bowl). Option B: store a real floorplan per
      **venue** — `venues.map_svg` (or a file on a disk) whose `<path data-sector="CODE">` areas
      match the event's sector codes — render it inline and bind clicks by `data-sector`. Keep the
      sector CODE sourced from `event_sectors` (legend/filter/listings unchanged); add a test/admin
      check that every `data-sector` in the SVG exists in `event_sectors` so codes can't drift.
      Needs real venue floorplans (or the Phase A admin to manage them).

## Verify
Full buy/sell/escrow/payout E2E passes in sandbox; bilingual + responsive audits clean; no Nafath
remnants; key screens pass the design-review pass.
