# Phase 4 — Event Detail & Interactive Seat Map

> Load this file + `../handoff-brief.md`. Commit after each completed task.
> Use the design skills + `stitch` MCP; all copy in `lang/ar` + `lang/en`.

## Context you need
- **Sector codes** (R1, G1, G2, B1, B2, A…) come from `event_sectors` and must be **identical**
  across the venue map, the filter list, and the listings list, and between mobile + desktop. This
  was a repeated defect in design review — treat as a hard requirement.
- Guarantee badge renders the locked Arabic `ضمان تذكرتك الكامل 100%` (+ agreed English counterpart).

## Tasks
- [x] Event detail page layout (banner with category/match-title/date/venue, breadcrumb).
- [x] Venue map from `event_sectors` — interactive SVG sector map (two tiers around a pitch/stage);
      sectors are clickable (`wire:click="selectSector"`) + a colour legend with per-sector counts.
- [x] Filter panel (sector, ticket count, adjacent-only toggle, max price) wired live to the listings.
- [x] Sector codes come from one `$sectors` collection (from `event_sectors`) consumed by the map,
      the legend, the filter dropdown, and the listing chips — identical by construction, same markup
      at every breakpoint. Covered by a test.
- [x] `<x-guarantee-badge>` component (locked `ضمان تذكرتك الكامل 100%` / EN) placed on the banner.

## Done this pass
- `App\View\Components\GuaranteeBadge` (+ view) — single-source locked wording, `sm|md|lg`.
- Livewire `Event\Show` (`/events/{slug}`, `events.show`): sector select syncs map ↔ dropdown,
  listings filtered by sector/qty/adjacent/max-price; `Listing::seatInfo()` localized accessor.
- `event.php` lang (ar+en) incl. `tickets_count` pluralization; event-card "View tickets" now links
  to the detail page.
- `tests/Feature/EventShowTest.php` (3): codes+badge render, selecting a sector filters listings,
  adjacent-only narrows them. Fixed the scaffold `ExampleTest` to seed (home is now DB-backed). Suite 16 green.

## Map geometry (Option A — done)
- Added `event_sectors.shape` (JSON) + `EventSector::bowlShape()` → real stadium-bowl geometry
  (elliptical annular segments around a central pitch) in a 400×300 viewBox. Seeder + a backfill
  populate it; the map renders `<polygon>`s from `shape`, falling back to the schematic tiers when a
  sector has none. Sector CODE stays the single source (map/legend/filter/listings unchanged).
- **Upgrade to Option B** (per-venue SVG floorplan) is tracked in `phase-9-polish-qa.md`.

## Deferred / follow-ups
- "Buy now" points to login/`#` until **Phase 6 (checkout & escrow)** builds the order flow.

## Key files
`app/Livewire/Event/Show.php`, `resources/views/livewire/event/*`,
`app/View/Components/GuaranteeBadge.php`, `lang/ar`+`lang/en`.

## Verify
Selecting a sector on the map filters listings; codes identical across all three views and both
breakpoints; badge shows locked text per locale; both locales render.
