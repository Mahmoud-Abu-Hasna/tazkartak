# Phase 3 — Browsing: Home, Category, Search

> Load this file + `../handoff-brief.md`. Commit after each completed task.
> Use the design skills + `stitch` MCP per screen; all copy in `lang/ar` + `lang/en`.

## Tasks
- [ ] Home: hero, best-selling, categories grid, nearby events, trust strip, footer.
- [ ] Category/Section page: filters + upcoming/past event sections.
- [ ] Search: results list + empty state with suggestions.
- [ ] Wire the country/city switcher through `CountryContext` so it **actually filters** the events
      shown (currency/VAT/payment-methods follow the active country too).

## Key files
`app/Livewire/Home.php`, `app/Livewire/Category.php`, `app/Livewire/Search.php`,
`resources/views/livewire/*`, `lang/ar`+`lang/en`.

## Verify
Changing country/city changes the visible events + currency formatting; search empty state shows;
both locales render; mobile + desktop.
