# Phase A — Admin Panel (internal staff)

> **DECISION GATE — do not build admin UI until the user picks the theme/approach.**
> Load this file + `../handoff-brief.md`. Runs after Phase 6 for the escrow/moderation parts;
> catalog/config can start earlier.

## Decision gate (discuss with the user first)
Choose the admin **theme / approach** together before writing any admin UI. Options to present:
- **(a) Filament** — fast Laravel admin, batteries-included CRUD + auth.
- **(b) Custom Tailwind admin** — matches "Majestic Pulse", built with the design skills.
- **(c) Purchased / open-source Tailwind admin template**.
Lay out trade-offs then: build speed vs. visual control vs. bilingual/RTL support. Do not assume one.

## Tasks (scope — sequence after the gate)
- [ ] **Listing moderation:** review pending listings (incl. the private-disk PDF), accept/reject,
      view status lifecycle.
- [ ] **Escrow & payouts:** confirm buyer attendance, release held funds within the 48-business-hour
      window, view the ledger/transactions.
- [ ] **Double-use handling:** review flagged cases, apply the 120% penalty.
- [ ] **Catalog & config:** manage countries (currency/VAT/payment methods), cities, venues, events,
      event sectors; manage users.

## Notes
- Admin actions are gated to the `users` **admin/staff** flag — enforce server-side.
- Reuse `Money` / `CountryContext`; keep money in minor units; ledger writes atomic with state.
- Admin copy is bilingual too unless the user decides the admin panel is single-language.

## Verify
Admin can accept/reject a listing and see the PDF; attendance confirmation releases escrow and
writes the payout ledger entry atomically; penalty applies at 120%; catalog CRUD works per country;
non-admin users cannot reach any admin action.
