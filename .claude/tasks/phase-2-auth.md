# Phase 2 — Auth & Account Screens

> Load this file + `../handoff-brief.md`. Commit after each completed task.
> Frontend work must use the `impeccable` / `ui-ux-pro-max` / `frontend-design` skills and the
> `stitch` MCP design for each screen. Every string goes in `lang/ar` + `lang/en`.

## Context you need
- **No Nafath / national-ID verification** — it was dropped from scope. Strip any Nafath copy/UI
  carried over from the Stitch designs on Login/Register/Sell; use plain account verification.

## Tasks
- [ ] Login (Livewire component, matches reviewed design minus any Nafath UI).
- [ ] Register: standard email/phone + password signup, no national-ID step.
- [ ] User dashboard shell with tabs: My Orders/Tickets, My Listings, My Profile, Rewards.
- [ ] Session/auth guards, email/phone verification (plain), password reset flow.

## Key files
`app/Livewire/Auth/*`, `app/Livewire/Dashboard/*`, routes in `routes/web.php`, `lang/ar`+`lang/en`.

## Verify
Register → login → dashboard works; both locales render (RTL/LTR); password reset works; no Nafath
copy anywhere; mobile 375px + desktop.
