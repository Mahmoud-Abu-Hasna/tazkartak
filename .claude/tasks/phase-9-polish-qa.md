# Phase 9 — Polish & QA

> Load this file + `../handoff-brief.md`. Commit after each completed task.

## Tasks
- [ ] Visual QA: every page vs. its Stitch reference (via the `stitch` MCP), unified header/footer
      on every page. Run an **`impeccable` / `ui-ux-pro-max` design-review pass** over the key
      screens (home, event detail + seat map, checkout).
- [x] Confirm **no leftover Nafath** copy/UI anywhere — automated grep over `resources/views` + `lang`
      (source, not just rendered); reworded the two Blade comments that mentioned it. `QaAuditTest`.
- [x] **Bilingual audit (automated parts):** `QaAuditTest` asserts `lang/ar/*` and `lang/en/*` have
      **identical keys** across all 9 UI files, and that the locale switch **persists + flips `dir`**
      (ar→rtl, en→ltr). Currency/number/date formatting per locale is covered by `MultiCountryTest`
      (Money exponent) + the `isoFormat`/`NumberFormatter` usage. _Visual RTL spot-check still pending._
- [ ] Responsive check at 375px + desktop (seat map and checkout especially).
- [x] **End-to-end** `buy → sell → escrow → payout` in sandbox — `EndToEndFlowTest`: seller lists →
      admin accepts → buyer pays (fake gateway, signed callback) → escrow hold + listing sold +
      buyer PDF access (stranger 403) → admin confirms attendance → payout blocked before the
      48-business-hour window, released after → seller payout ledgered.

## Done (QA automation pass)
- `tests/Feature/QaAuditTest.php` (3) + `tests/Feature/EndToEndFlowTest.php` (1). Full suite 62 green.

## Remaining
- `impeccable`/`ui-ux-pro-max` **design-review pass** on home / event+seatmap / checkout (visual).
- **Responsive** 375px + desktop spot-check (seat map + checkout).
- **Seat-map Option B** (per-venue SVG floorplan) — see below.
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
