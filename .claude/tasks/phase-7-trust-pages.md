# Phase 7 — Trust & Static Pages

> Load this file + `../handoff-brief.md`. Commit after each completed task.
> Use the design skills + `stitch` MCP; all copy in `lang/ar` + `lang/en`. No identity-verification
> (Nafath) copy anywhere.

## Tasks
- [x] About Us (`/about`): trust pillars (authenticity / escrow / instant transfer — **no Nafath**),
      trust stats, and the terms charter (buyer rights, seller rules incl. 120% penalty, refund policy)
      with the guarantee badge.
- [x] FAQ (`/faq`): Alpine searchable + category-filterable accordion, 6 Q&A, no-results + help CTA.
- [x] Contact Us (`/contact`): validated Livewire form with **priority routing** (live-gate → high),
      reference number on success, + WhatsApp / phone / email channel cards.

## Done this pass
- `App\Livewire\Pages\{About,Faq,Contact}` + views; shared `x-page-tabs`; all copy in
  `lang/{ar,en}/pages.php` (About pillars/stats/terms, FAQ items+categories, Contact subjects/channels).
- Public routes `/about`, `/faq`, `/contact`; footer trust links now point to them.
- `tests/Feature/PagesTest.php` (5): all three render for guests, **no Nafath/national-ID copy** in
  ar or en, FAQ shows questions, contact validates, gate issues route as high priority. Suite 40 green.

## Notes
- Contact submissions aren't persisted/emailed yet (no messaging backend) — the form validates,
  assigns a priority + reference, and confirms; wiring to a queue/inbox is a later ops task.

## Key files
`app/Livewire/Pages/*`, `resources/views/livewire/pages/*`, `lang/ar`+`lang/en`.

## Verify
All three pages render in both locales (RTL/LTR), mobile + desktop; FAQ search works; contact form
validates and routes by priority; no Nafath copy.
