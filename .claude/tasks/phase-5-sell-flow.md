# Phase 5 — Sell Flow

> Load this file + `../handoff-brief.md`. Commit after each completed task.
> Use the design skills + `stitch` MCP; all copy in `lang/ar` + `lang/en`. No Nafath UI.

## Context you need
- Listing a ticket uses the **original PDF file only** (no photos). **Adjacent seats = one listing;
  separate seats = one listing per ticket.**
- PDFs are stored on a **private** disk, never public; access is ownership-gated.
- Listing lifecycle: `pending review → accepted → sold`, or `rejected`.

## Tasks
- [ ] 4-step Livewire wizard: event select → sector/price/quantity → **PDF upload** → review & confirm.
- [ ] PDF-only upload validation (reject images); store on the private disk.
- [ ] Adjacent-seats-in-one-listing vs separate-seats-per-listing logic.
- [ ] Listing status lifecycle with guarded transitions.

## Key files
`app/Livewire/Sell/Wizard.php` (+ step components), `config/filesystems.php` (private disk),
`app/Models/Listing.php` (status enum + transitions), `lang/ar`+`lang/en`.

## Verify
Wizard completes end-to-end; non-PDF uploads rejected; PDF lands on private disk (not public URL);
adjacent vs separate seats produce the right number of listings; new listing is `pending review`.
