# Phase 3 — Browsing: Home, Category, Search

> Load this file + `../handoff-brief.md`. Commit after each completed task.
> Use the design skills + `stitch` MCP per screen; all copy in `lang/ar` + `lang/en`.

## Tasks
- [x] Home: hero, featured, categories grid, upcoming events, trust strip (unified footer already global).
- [x] Category/Section page (`/category/{slug}`): all/upcoming/past filter + country-scoped event grid.
- [x] Search (`/search?q=`): live results grid + prompt + empty state with suggestions & popular searches.
- [x] Country/city switcher wired through `CountryContext` — **actually filters** visible events
      (`visibleEvents()`), and currency/VAT/payment-methods already follow the active country.

## Done this pass
- `CountryContext`: added `cityId()`/`setCity()` (city never crosses countries) and `visibleEvents()`
  (published + active-country + optional city), the single source browsing reads from.
- `Event`: `scopePublished/Upcoming/Past`, `isPast()`, `priceFrom()` (min accepted listing → min
  sector base price, in the event's currency).
- Livewire `Home`, `Category`, `Search` + views; reusable `x-event-card`; `browse.php` lang (ar+en).
- Header location pill is now a working country+city dropdown (`country.switch`/`city.switch` routes);
  header search submits to `/search`.
- `tests/Feature/BrowsingTest.php` — 4 passing (country-scoped home, category filter, search match,
  empty state). Full suite green (11).

## Deferred / follow-ups
- Event cards' "View tickets" button and category/search links to the **event-detail** page land in
  Phase 4 (seat map) — they point to `#` until that route exists.
- No event posters in seed data yet → cards fall back to a branded gradient + category icon.

## Key files
`app/Livewire/Home.php`, `app/Livewire/Category.php`, `app/Livewire/Search.php`,
`resources/views/livewire/*`, `lang/ar`+`lang/en`.

## Verify
Changing country/city changes the visible events + currency formatting; search empty state shows;
both locales render; mobile + desktop.
