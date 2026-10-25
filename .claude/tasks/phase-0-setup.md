# Phase 0 — Project Setup

> Load this file + `../handoff-brief.md` for context. Check boxes as you complete tasks; commit
> after each. If you stop mid-task, leave `<!-- stopped here: ... -->` under it.

## Context you need
- Stack: Laravel (latest stable, PHP 8.2+), **Livewire 3 + Alpine.js**, Vite + Tailwind, **MySQL**.
- Fully bilingual **Arabic + English** (RTL for `ar`, LTR for `en`); `ar` is the default locale.
- Design system "Majestic Pulse": indigo `#241442`, orange `#FF6B00`, emerald `#00875A`; radii
  `0.75rem`/`1rem`; ambient indigo-tinted shadows; **IBM Plex Sans / IBM Plex Sans Arabic**.

## Actual versions (differs from plan — both newer, same architecture)
- Laravel **13.38**, Livewire **4.4** (plan said LW3; Alpine bundled with Livewire).
- **Tailwind v4** → tokens live in `resources/css/app.css` `@theme` (no `tailwind.config.js`).

## Tasks
- [x] Scaffold Laravel 13; `.env` set (`APP_NAME=Tazkartak`, `APP_LOCALE=ar`). On **SQLite** for
      Phase 0; MySQL lines prepared (commented) for Phase 1. <!-- stopped here: MySQL DB creation + creds deferred to Phase 1 per user ("tell me when DB connection needed") -->
- [x] Install & configure **Livewire 4** + Alpine; Vite + Tailwind v4.
- [ ] Register the **Google Stitch MCP** (design source) — **needs the user's API key**:
  ```
  claude mcp add stitch --transport http \
    --header "X-Goog-Api-Key: <STITCH_API_KEY>" https://stitch.googleapis.com/mcp
  ```
  Keep the real key out of git. <!-- stopped here: awaiting user to run this / provide key -->
- [x] Design tokens in `resources/css/app.css @theme` (colors, radii, shadows, IBM Plex fonts).
- [x] Direction-aware base layout `resources/views/components/layouts/app.blade.php`
      (`dir`/`lang` bound to `app()->getLocale()`). Verified: ar→rtl, en→ltr.
- [x] `lang/ar/layout.php` + `lang/en/layout.php`; `SetLocale` middleware (user→session→default) +
      `locale.switch` route. (User `locale` column added in Phase 1.)
- [x] Unified **header** + **footer** components (`resources/views/components/header.blade.php`,
      `footer.blade.php`).
- [x] Project **`CLAUDE.md`** with locked conventions.
- [x] `git init` + initial commit (`.env` untracked; `vendor/` ignored).

## Key files (as built)
`resources/css/app.css`, `vite.config.js`, `resources/views/components/layouts/app.blade.php`,
`resources/views/components/header.blade.php` + `footer.blade.php`, `resources/views/home.blade.php`,
`app/Http/Middleware/SetLocale.php`, `routes/web.php`, `lang/ar/layout.php`, `lang/en/layout.php`,
root `CLAUDE.md`.

## Verify
`php artisan serve` + `npm run dev` boot cleanly; base layout renders RTL in `ar` and LTR in `en`;
locale switcher flips direction; header/footer show on a test page.
