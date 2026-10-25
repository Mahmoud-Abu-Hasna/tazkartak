# Phase 1 — Data Model & Multi-Country Foundation

> Load this file + `../handoff-brief.md`. Commit after each completed task.

## Context you need
- Multi-country **live at launch**: `countries → cities → venues`. Nothing Saudi-specific hardcoded.
- Money is **integer minor units + currency code**, always via a `Money` value object.
- Bilingual: translatable user-facing fields resolve in both `ar` and `en`.

Launch countries (user-selected): **Saudi Arabia (SAR), UAE (AED), Kuwait (KWD)**.

## Tasks
- [x] Migrations/models: `countries`, `cities`, `venues` (+ `payment_methods` and the
      `country_payment_method` pivot).
- [x] `users`: `is_buyer`/`is_seller` + `is_admin`, `country_id`/`city_id`, `phone`, `locale`,
      `status` (added via `...100006_add_profile_fields_to_users_table`).
- [x] `event_categories`, `events`, `event_sectors` (single source of seat codes), `listings`,
      `orders`, `order_items`, `payments`, `transactions` (escrow ledger).
- [x] `CountryContext` service (currency/VAT/payment-methods driven by the `countries` row),
      registered as a singleton in `AppServiceProvider`.
- [x] `Money` value object (integer minor units, locale-aware `format()`, VAT via basis points).
- [x] Seeders: KSA/UAE/Kuwait with per-country currency/VAT/payment methods, cities, venues,
      events, sectors, demo users (admin/seller/buyer) and demo listings.
- [x] **Validated on throwaway SQLite** (`migrate:fresh --seed` + data/accessor checks).
- [x] **Ran `migrate:fresh --seed` on MySQL 8.4.3** — verified 3 countries / 8 cities / 4 venues /
      6 payment methods / 4 events / 24 sectors / 8 listings / 3 users; app serves HTTP 200 over
      MySQL sessions. (DB auth: account `tazkartak`@`%`, `caching_sha2_password`, password
      `tazkartak` in `.env`.)

## Localizable fields
Bilingual columns use `{base}_ar` / `{base}_en`; models expose a virtual accessor (e.g. `name`,
`title`) via `app/Models/Concerns/Localizable.php`. Money fields are `*_minor` integers + a
`currency` char(3). VAT stored as integer basis points (`vat_bps`, e.g. 1500 = 15%).

## Key files
`database/migrations/*`, `app/Models/*`, `app/Services/CountryContext.php`, `app/Support/Money.php`,
`database/seeders/*`.

## Verify
`php artisan migrate:fresh --seed` runs clean with all launch countries seeded; relationships
(`country→city→venue→event→sectors`) resolve; `Money` formats per active country; no float money.
