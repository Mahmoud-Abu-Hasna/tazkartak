# Phase 5 — Sell Flow

> Load this file + `../handoff-brief.md`. Commit after each completed task.
> Use the design skills + `stitch` MCP; all copy in `lang/ar` + `lang/en`. No Nafath UI.

## Context you need
- Listing a ticket uses the **original PDF file only** (no photos). **Adjacent seats = one listing;
  separate seats = one listing per ticket.**
- PDFs are stored on a **private** disk, never public; access is ownership-gated.
- Listing lifecycle: `pending review → accepted → sold`, or `rejected`.

## Tasks
- [x] 4-step Livewire wizard (`/sell`, auth): event select → sector/price/quantity/adjacent →
      **PDF upload** → review & confirm, with a stepper and a guarantee + 120%-penalty sidebar. No Nafath.
- [x] PDF-only upload (`mimes:pdf` + `mimetypes:application/pdf`, max 15 MB); stored on the private
      `tickets` disk (`storage/app/private/tickets`, `serve:false`) — never a public URL.
- [x] Adjacent seats → one listing (`quantity = N`, `is_adjacent`); separate seats → one listing per
      ticket (`quantity = 1`), each with its own PDF. Created atomically in a DB transaction.
- [x] Guarded listing lifecycle on the model: `markAccepted/markRejected/markSold/withdraw` via a
      `TRANSITIONS` map that throws `DomainException` on an illegal move. New listings = `pending_review`.

## Done this pass
- `config/filesystems.php`: private, non-served `tickets` disk.
- `App\Livewire\Sell\Wizard` (+ view) with `WithFileUploads`; per-step validation; first listing flips
  the user to `is_seller`. `sell.php` lang (ar+en) + validation attributes.
- Sell CTAs (header, home hero, dashboard) now route to `/sell`.
- `tests/Feature/SellFlowTest.php` (5): guest redirect, adjacent→1 listing (private PDF stored,
  price minor, seller flag), separate→N listings, non-PDF rejected (no listing created), transition
  guard. Full suite 21 green.

## Deferred / follow-ups
- Admin review that moves `pending_review → accepted/rejected` is **Phase A (admin panel)**; the
  guarded transitions it will call already exist here.
- Ownership-gated **download/serve** of the stored PDF comes with the order/escrow flow (Phase 6) and
  the admin review (Phase A).

## Key files
`app/Livewire/Sell/Wizard.php` (+ step components), `config/filesystems.php` (private disk),
`app/Models/Listing.php` (status enum + transitions), `lang/ar`+`lang/en`.

## Verify
Wizard completes end-to-end; non-PDF uploads rejected; PDF lands on private disk (not public URL);
adjacent vs separate seats produce the right number of listings; new listing is `pending review`.
