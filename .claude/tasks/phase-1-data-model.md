# Phase 1 — Data Model & Multi-Country Foundation

> Load this file + `../handoff-brief.md`. Commit after each completed task.

## Context you need
- Multi-country **live at launch**: `countries → cities → venues`. Nothing Saudi-specific hardcoded.
- Money is **integer minor units + currency code**, always via a `Money` value object.
- Bilingual: translatable user-facing fields resolve in both `ar` and `en`.

## Tasks
- [ ] Migrations/models: `countries` (code, name, currency, default_locale, vat_rate, active flags),
      `cities` (belongs to country), `venues` (belongs to city).
- [ ] `users`: role flags `is_buyer`/`is_seller` (both allowed) + **admin/staff** flag;
      `country_id`/`city_id`, phone, status.
- [ ] `events`, `event_sectors` (sector code + label + price band — the **single source** of sector
      codes), `listings` (event, sector, qty, adjacent flag, price minor-units, status, PDF path),
      `orders`, `payments`, and a ledger/`transactions` table for escrow holds + seller payouts.
- [ ] `CountryContext` service (`app/Services/CountryContext.php`) — resolves active country from
      header selector → session; exposes currency, formatting, active payment methods, VAT, visible
      cities/venues/events.
- [ ] `Money` value object (`app/Support/Money.php`) — minor units + currency, locale-aware format.
- [ ] Seeders: **all launch Gulf countries** with currency/VAT/payment-method config, sample cities,
      venues, events, sectors for local dev.

## Key files
`database/migrations/*`, `app/Models/*`, `app/Services/CountryContext.php`, `app/Support/Money.php`,
`database/seeders/*`.

## Verify
`php artisan migrate:fresh --seed` runs clean with all launch countries seeded; relationships
(`country→city→venue→event→sectors`) resolve; `Money` formats per active country; no float money.
