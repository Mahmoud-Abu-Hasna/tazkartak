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

## Done
- QA automation: `QaAuditTest` (3) + `EndToEndFlowTest` (1).
- Seat-map Option B: `venues.map_svg` + floorplan rendering + `SeatMapFloorplanTest` (4). Suite 66 green.

## Remaining
- `impeccable`/`ui-ux-pro-max` **design-review pass** on home / event+seatmap / checkout (visual).
- **Responsive** 375px + desktop visual spot-check (seat map + checkout).
- [x] **Seat map — Option B (per-venue SVG floorplan).** Added `venues.map_svg`; the event map
      renders the venue floorplan inline when present (clicks + highlight bound by `data-sector`,
      synced to `$wire.sector`), falling back to the Option-A bowl otherwise. Sector CODE still comes
      from `event_sectors`. `Venue::mapSvgSectorCodes()` + `SeatMapFloorplanTest` guard against drift
      (every `data-sector` must be a real event sector). Seeded a sample floorplan on Kingdom Arena.
      _Remaining: managing `map_svg` from the admin events screen (optional), and real venue artwork._

## Verify
Full buy/sell/escrow/payout E2E passes in sandbox; bilingual + responsive audits clean; no Nafath
remnants; key screens pass the design-review pass.
