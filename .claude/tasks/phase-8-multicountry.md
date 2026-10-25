# Phase 8 — Multi-Country Rollout Readiness

> Load this file + `../handoff-brief.md`. Commit after each completed task.

## Tasks
- [ ] Audit that every currency symbol / amount format / VAT / payment-method list is driven by the
      `countries` config and `CountryContext`, never hardcoded.
- [ ] Confirm all launch countries' seed data is complete and switchable; verify payment-method and
      VAT differences render correctly per country.

## Verify
Switching between each launch country shows the correct currency formatting, VAT text, and payment
methods, with no SAR-only / hardcoded remnants; all launch countries have complete catalog data.
