# Phase 2 — Auth & Account Screens

> Load this file + `../handoff-brief.md`. Commit after each completed task.
> Frontend work must use the `impeccable` / `ui-ux-pro-max` / `frontend-design` skills and the
> `stitch` MCP design for each screen. Every string goes in `lang/ar` + `lang/en`.

## Context you need
- **No Nafath / national-ID verification** — it was dropped from scope. Strip any Nafath copy/UI
  carried over from the Stitch designs on Login/Register/Sell; use plain account verification.

## Tasks
- [x] Login (Livewire component, matches reviewed design minus any Nafath UI). Email **or** phone + password, remember-me, rate-limited, blocked-account guard.
- [x] Register: standard email/phone + password signup, no national-ID step. Seller opt-in, terms consent, Alpine password-strength meter.
- [x] User dashboard shell with tabs: My Orders/Tickets, My Listings, My Profile, Rewards. Tabs via Livewire `$tab`; real orders/listings with empty states; editable profile + password; email-verify banner.
- [x] Session/auth guards (`guest`/`auth` groups), **email** verification (notice + signed link + resend), password reset flow (forgot + reset). <!-- phone verification deferred: no SMS provider configured yet (Twilio/Msegat per brief) — wire in a later phase. -->

## Done this pass
- Stitch designs pulled via the `stitch` MCP (project `5782133030668563605`); Login/Register/Dashboard rebuilt from them with **Nafath + social sign-in + national-ID copy stripped**.
- MD3 semantic token layer (what Stitch emits) registered once in `resources/css/app.css @theme`; Material Symbols added to the base layout. All 13 Stitch screens now render verbatim against Majestic Pulse.
- Raw Stitch exports archived in `.claude/website-design/` (5 HTML + manifest with every screen's resource id).
- Header account control wired for auth state (login/register vs dashboard/logout).
- Bilingual: new `lang/{ar,en}/auth.php`, `dashboard.php`, `ar/validation.php`+`ar/passwords.php`, `en/validation.php` (attributes), layout keys.
- `tests/Feature/AuthFlowTest.php` — 7 passing (register, email+phone login, blocked/bad-creds rejection, consent required, profile+password update).

## Deferred / follow-ups
- Phone verification (needs SMS driver).
- The unified **header/footer** still use the Phase-0 indigo-brand markup, not the richer Stitch header (sub-nav, trust badge). Reconcile in Phase 3 (browsing) so it's done once across all screens.

## Key files
`app/Livewire/Auth/*`, `app/Livewire/Dashboard/*`, routes in `routes/web.php`, `lang/ar`+`lang/en`.

## Verify
Register → login → dashboard works; both locales render (RTL/LTR); password reset works; no Nafath
copy anywhere; mobile 375px + desktop.
