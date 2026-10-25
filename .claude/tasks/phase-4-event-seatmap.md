# Phase 4 — Event Detail & Interactive Seat Map

> Load this file + `../handoff-brief.md`. Commit after each completed task.
> Use the design skills + `stitch` MCP; all copy in `lang/ar` + `lang/en`.

## Context you need
- **Sector codes** (R1, G1, G2, B1, B2, A…) come from `event_sectors` and must be **identical**
  across the venue map, the filter list, and the listings list, and between mobile + desktop. This
  was a repeated defect in design review — treat as a hard requirement.
- Guarantee badge renders the locked Arabic `ضمان تذكرتك الكامل 100%` (+ agreed English counterpart).

## Tasks
- [ ] Event detail page layout (banner, date/venue info).
- [ ] Venue map from `event_sectors` — interactive sector map (Alpine.js + SVG).
- [ ] Filter panel (ticket count, sector, adjacent-only toggle, max price) wired to the listings list.
- [ ] Verify sector codes match exactly across map / filter / listings, mobile + desktop.
- [ ] Guarantee badge component placed on the detail page.

## Key files
`app/Livewire/Event/Show.php`, `resources/views/livewire/event/*`,
`app/View/Components/GuaranteeBadge.php`, `lang/ar`+`lang/en`.

## Verify
Selecting a sector on the map filters listings; codes identical across all three views and both
breakpoints; badge shows locked text per locale; both locales render.
