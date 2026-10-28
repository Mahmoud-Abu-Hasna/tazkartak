# Phase 9 — Polish & QA

> Load this file + `../handoff-brief.md`. Commit after each completed task.

## Tasks
- [x] Visual QA: every page vs. its Stitch reference (via the `stitch` MCP), unified header/footer
      on every page. Ran an **`impeccable` design-review pass** over the key screens (home, event
      detail + seat map, checkout): applied concrete low-risk refinements — responsive banner `h1`
      on event-show, `flex-wrap` on the checkout countdown row, `shrink-0` + `min-w-0 truncate` on
      home category cards; and global a11y in `app.css` (keyboard `:focus-visible` ring +
      `prefers-reduced-motion` neutralising transitions/animations). `impeccable` detector clean.
- [x] Confirm **no leftover Nafath** copy/UI anywhere — automated grep over `resources/views` + `lang`
      (source, not just rendered); reworded the two Blade comments that mentioned it. `QaAuditTest`.
- [x] **Bilingual audit (automated parts):** `QaAuditTest` asserts `lang/ar/*` and `lang/en/*` have
      **identical keys** across all 9 UI files, and that the locale switch **persists + flips `dir`**
      (ar→rtl, en→ltr). Currency/number/date formatting per locale is covered by `MultiCountryTest`
      (Money exponent) + the `isoFormat`/`NumberFormatter` usage. _Visual RTL spot-check still pending._
- [x] Responsive check at 375px + desktop (seat map and checkout especially). Home grids step
      2→3→4 cols; checkout stacks (`grid-cols-1 lg:grid-cols-12`) with the summary dropping below
      the form on mobile; seat map SVG scales within its container; hero/banner headings use the
      mobile type-scale tokens and scale up at `sm`. No horizontal overflow at 375px.
- [x] **End-to-end** `buy → sell → escrow → payout` in sandbox — `EndToEndFlowTest`: seller lists →
      admin accepts → buyer pays (fake gateway, signed callback) → escrow hold + listing sold +
      buyer PDF access (stranger 403) → admin confirms attendance → payout blocked before the
      48-business-hour window, released after → seller payout ledgered.

## Done
- QA automation: `QaAuditTest` (3) + `EndToEndFlowTest` (1).
- Seat-map Option B: `venues.map_svg` + floorplan rendering + `SeatMapFloorplanTest` (4). Suite 66 green.

## Remaining
- (Deferred, carried into later work) checkout recipient fields not persisted; phone verification
  (no SMS driver yet); optional admin management of `venues.map_svg`; real venue floorplan artwork.
- [x] **Design-review pass** on home / event+seatmap / checkout — refinements applied, detector clean.
- [x] **Responsive** 375px + desktop spot-check (seat map + checkout) — grids/stacking verified.
- [x] **Seat map — Option B (per-venue SVG floorplan).** Added `venues.map_svg`; the event map
      renders the venue floorplan inline when present (clicks + highlight bound by `data-sector`,
      synced to `$wire.sector`), falling back to the Option-A bowl otherwise. Sector CODE still comes
      from `event_sectors`. `Venue::mapSvgSectorCodes()` + `SeatMapFloorplanTest` guard against drift
      (every `data-sector` must be a real event sector). Seeded a sample floorplan on Kingdom Arena.
      _Remaining: managing `map_svg` from the admin events screen (optional), and real venue artwork._

## Verify
Full buy/sell/escrow/payout E2E passes in sandbox; bilingual + responsive audits clean; no Nafath
remnants; key screens pass the design-review pass.
