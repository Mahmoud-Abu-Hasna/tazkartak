# Phase 6 — Checkout, Payment & Escrow

> Load this file + `../handoff-brief.md`. Commit after each completed task.
> Use the design skills + `stitch` MCP; all copy in `lang/ar` + `lang/en`.
> **Route this phase's diff through security-qa before shipping** (money/escrow/IDOR).

## Context you need
- Money is **integer minor units + currency**; never float; never trust client-supplied amounts.
- Escrow: hold buyer's funds on payment → release to seller **only after confirmed attendance**,
  within a **48-business-hour** payout window. Ledger/`transactions` writes are **atomic** with the
  order-state change.
- **120% double-use penalty** on the ticket's value if a seller uses/resells outside the platform.
- Payments go through a `PaymentGateway` interface; **MyFatoorah** is the default sandbox driver.
  Verify callbacks server-side; payment methods shown are filtered by the active country.

## Tasks
- [ ] Cart/checkout page (order summary, recipient info, payment-method cards filtered by country).
- [ ] `PaymentGateway` interface + **MyFatoorah** driver in sandbox/test mode (mada or Visa/MC first).
- [ ] Escrow logic: hold on payment → release on confirmed attendance within 48 business hours.
- [ ] 120% double-use penalty detection/flagging (manual review acceptable initially).
- [ ] Checkout countdown timer (reserved seats expire) — Alpine.

## Key files
`app/Livewire/Checkout.php`, `app/Services/Payments/*`, `app/Services/Escrow/*`,
`app/Models/{Order,Payment,Transaction}.php`, `lang/ar`+`lang/en`.

## Verify
In sandbox: a paid order records a hold in the ledger; funds release only on confirmed attendance
within the 48h window; double-use flags at 120%; callback verified server-side; amounts match
server-computed values; both locales render.
