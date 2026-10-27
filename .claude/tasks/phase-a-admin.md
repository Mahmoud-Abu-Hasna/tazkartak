# Phase A — Admin Panel (internal staff)

> Load this file + `../handoff-brief.md`. Runs after Phase 6 for the escrow/moderation parts;
> catalog/config can start earlier.

## Decision gate — RESOLVED (2026-10-27)
- **Approach:** custom **Livewire + Tailwind** admin (option b), **styled closely to the Metronic
  admin theme** — emulate Metronic's look/layout (fixed sidebar + topbar, light-gray canvas, white
  cards, subtle borders, data tables, badges) with our own Tailwind using the Majestic Pulse / MD3
  tokens for accents. Do **not** pull licensed Metronic assets; reproduce the feel.
- **Language:** **bilingual AR/EN** with RTL/LTR, like the rest of the app (`lang/{ar,en}/admin.php`).
- Rationale: Livewire 4 (Filament 3 targets LW3), RTL/i18n already solved, and the escrow/moderation
  actions wire straight into existing guarded services.

## Tasks (scope — sequence after the gate)
- [x] **Admin foundation:** `admin` middleware (server-side staff gate), Metronic-style bilingual
      admin layout (sidebar + topbar, RTL/LTR), `/admin` dashboard with live counts, header admin link.
- [x] **Listing moderation:** review pending listings in a table, view the private-disk PDF
      (admin-gated), accept / reject-with-reason via the guarded `Listing` transitions.
- [x] **Escrow & payouts** (`/admin/orders`): confirm attendance, release held funds (enabled only
      after the 48-business-hour window), per-order ledger of transactions; guarded actions flash a
      friendly error instead of 500.
- [x] **Double-use handling** (`/admin/disputes` + flag action on orders): flag → 120% penalty via
      `EscrowService::flagDoubleUse`, review disputed orders, mark the penalty collected.
- [x] **Catalog & config:** `/admin/events` (events CRUD + manage seat **sectors** — single-source
      codes, auto re-flowed geometry; country follows the venue), `/admin/countries` (per-country VAT +
      active payment methods + active toggle), `/admin/places` (**cities & venues** CRUD with
      toggle/delete guards), `/admin/users` (role + status toggles, self-protected).

**Phase A complete.** Admin covers every action the end-to-end flow needs.

## Done (catalog/users pass)
- `Admin\Users` (toggle buyer/seller/admin + block/unblock; can't edit own account),
  `Admin\Events` (create/edit + nested sector add/delete with `bowlShape` re-layout),
  `Admin\Countries` (VAT bps, payment-method pivot, active). Sidebar gained Countries.
- admin lang extended (users/events/countries). `tests/Feature/AdminCatalogTest.php` (4):
  user toggles + self-protection, event create (country follows venue) + sector add (geometry +
  minor-unit price), country VAT + payment-method toggle, pages render. Full suite 54 green.

## Done (cities/venues pass)
- `Admin\Places` (`/admin/places`): cities & venues add / toggle-active / delete, with guards
  (no deleting a city with venues or a venue with events). `tests/Feature/AdminPlacesTest.php` (4).
- **Full suite 58 green.** Phase A finished — next is Phase 9 (polish/QA + E2E + seat-map Option B).

## Done (escrow/disputes pass)
- `Admin\Orders` (confirm attendance / release payout / flag double-use, ledger view) and
  `Admin\Disputes` (review + mark collected), both calling the existing guarded `EscrowService`.
- admin lang extended (orders/disputes/tx). `tests/Feature/AdminEscrowTest.php` (2): confirm →
  release-after-window (and refused before), flag double-use → 120% penalty → collected. Suite 50 green.

## Done this pass
- `App\Http\Middleware\EnsureUserIsAdmin` (alias `admin`): guests → login, non-admin → 403.
- `components.layouts.admin` (Metronic-style, bilingual, RTL); nav auto-hides routes not built yet.
- `Admin\Dashboard` (pending listings / held escrow / open disputes / orders) + `Admin\Listings`
  (accept / reject-with-reason). PDF download route now also allows admins.
- `admin.php` lang (ar+en). `tests/Feature/AdminListingReviewTest.php` (4): gate (guest→login,
  non-admin→403), panel opens, accept, reject-requires-reason. Full suite 48 green.

## Next
- Escrow/payouts admin (calls the existing `EscrowService::confirmAttendance/releasePayout`), disputes
  (`flagDoubleUse`), catalog/config CRUD, and user management — then full E2E in Phase 9.

## Notes
- Admin actions are gated to the `users` **admin/staff** flag — enforce server-side.
- Reuse `Money` / `CountryContext`; keep money in minor units; ledger writes atomic with state.
- Admin copy is bilingual too unless the user decides the admin panel is single-language.

## Verify
Admin can accept/reject a listing and see the PDF; attendance confirmation releases escrow and
writes the payout ledger entry atomically; penalty applies at 120%; catalog CRUD works per country;
non-admin users cannot reach any admin action.
