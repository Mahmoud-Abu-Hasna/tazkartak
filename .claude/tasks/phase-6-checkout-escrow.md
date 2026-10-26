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
- [x] Checkout page (`/checkout/{listing}`): order summary, recipient info, payment-method cards
      **filtered by the order's country**, Alpine seat-hold countdown, guarantee badge.
- [x] `PaymentGateway` interface + **FakeGateway** (default, signed return + server-side verify) and a
      **MyFatoorah** sandbox driver (SendPayment / GetPaymentStatus); bound by `services.payments.driver`.
- [x] Escrow in `EscrowService`: hold on verified payment → release only after confirmed attendance +
      48 **business** hours (`BusinessHours`, Gulf Fri/Sat weekend); ledger `transactions` writes atomic
      with the order-state change; accepted→sold taken under `lockForUpdate`.
- [x] 120% double-use penalty (`flagDoubleUse()`): penalty = 120% of ticket value (minor units),
      voids the hold, attributed to the seller.
- [x] Alpine countdown on the reserved seat hold; expiry blocks payment.

## Done this pass
- Server-side pricing in `OrderService::reserve()` (subtotal = price×qty, + service fee bps, + VAT bps),
  reservation with a 10-min hold; can't buy your own listing; reuses a live pending order.
- Callback (`checkout.callback`) is owner-gated + idempotent and **reconciles the gateway amount against
  the order total/currency** before `EscrowService::holdOnPayment()` settles.
- Ownership-gated ticket PDF download (`tickets.download`) from the private, non-served `tickets` disk
  (buyer of a paid/attended/released order, or the seller).
- Dashboard: buyer "confirm attendance" (owner-gated) + ticket download + payout status.
- `checkout.php` lang (ar+en). `tests/Feature/CheckoutEscrowTest.php` (10): server-priced amounts,
  escrow hold + listing sold, tampered-signature reject, gateway amount-mismatch reject, callback
  owner-gate, payout only after attendance+window, double-use 120%, PDF IDOR. Full suite 31 green.

## Security review (security-qa) — findings & resolutions
Routed through `security-qa` before shipping. Fixed:
- **H1** gateway reference now bound to the order (persisted at `pay()`, MyFatoorah `verify()` requires
  `CustomerReference === order_number`) + callback replay-guard rejects a paid reference reused on
  another order.
- **H2** gateway binding fails closed — `fake` only in local/testing, unknown driver throws.
- **H3** unfulfillable paid order (listing withdrawn/taken) → `refundUnfulfilled()` cancels + records a
  refund in the ledger; `reserve()` also refuses a listing another buyer is actively holding.
- **M2** `releasePayout` reads + locks inside the transaction (no double-release).
- **M3** `flagDoubleUse` is idempotent, guarded to paid/attended, and moves the order to `disputed`.
- **M4** `confirmAttendance` requires the event to have started.
- **M5** MyFatoorah money is integer-string (no floats); currency caveat documented.
- **M6** `holdOnPayment` re-checks `pending` under `lockForUpdate` inside the transaction.
- Audit: rejected callbacks now write a `failed` Payment row + `Log::warning`.

Accepted / deferred (noted, not security-blocking):
- `releasePayout`/`flagDoubleUse` have no caller yet — the **Phase A admin** panel will invoke them
  behind its staff guard (the money guards here already hold).
- Buy/sell are `auth` but not `verified` (intentional — not gating transactions on email verification).
- Recipient fields on checkout are collected but not yet persisted (future notifications).
- `BusinessHours` uses the app timezone (low). Reservation-expiry is enforced at `pay()`; settlement
  relies on the sold-guard + refund path if a hold lapses.

## Key files
`app/Livewire/Checkout.php`, `app/Services/Payments/*`, `app/Services/Escrow/*`,
`app/Models/{Order,Payment,Transaction}.php`, `lang/ar`+`lang/en`.

## Verify
In sandbox: a paid order records a hold in the ledger; funds release only on confirmed attendance
within the 48h window; double-use flags at 120%; callback verified server-side; amounts match
server-computed values; both locales render.
