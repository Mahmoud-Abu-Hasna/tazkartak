# Phase 8 — Multi-Country Rollout Readiness

> Load this file + `../handoff-brief.md`. Commit after each completed task.

## Tasks
- [x] Audited: currency, amount formatting, VAT and payment-method lists are all driven by the
      `countries` row + `CountryContext`. No hardcoded currency symbol, VAT rate, `+966`, or SAR-only
      assumption in `app/` or `resources/views/` (only `config('app.default_currency','SAR')` fallbacks).
- [x] Confirmed all three launch countries' seed data is complete and switchable, with real per-country
      differences verified by tests.

## Found & fixed
- **Money exponent bug:** `Money::format()` hardcoded a 2-decimal exponent, so 3-decimal currencies
  (KWD/BHD/OMR) were formatted 10× wrong. `Money` now derives the minor-unit exponent from the ISO
  currency (`exponent()`), and `format()` no longer takes an exponent argument.

## Launch-country data (seeded, switchable)
| Country | Currency (exp) | VAT | Payment methods |
|---|---|---|---|
| SA | SAR (2) | 15% | mada, visa_mastercard, apple_pay, tabby, tamara |
| AE | AED (2) | 5% | visa_mastercard, apple_pay, tabby, tamara (no mada) |
| KW | KWD (**3**) | 0% | knet, visa_mastercard, apple_pay |

Each country has cities, venues, events and sectors; switching changes visible events, currency
formatting, VAT and payment methods.

## Verify
- `tests/Feature/MultiCountryTest.php` (4): CountryContext follows the active country (currency/VAT/
  payment-methods/visible-events); payment methods are country-specific (KNET only KW, mada only SA);
  Money formats with each currency's own exponent (KWD 3-dp vs SAR 2-dp); VAT differs per country.
  Full suite 44 green.

## Verify
Switching between each launch country shows the correct currency formatting, VAT text, and payment
methods, with no SAR-only / hardcoded remnants; all launch countries have complete catalog data.
