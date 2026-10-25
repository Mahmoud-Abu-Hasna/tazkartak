# Phase 0 — Project Setup

> Load this file + `../handoff-brief.md` for context. Check boxes as you complete tasks; commit
> after each. If you stop mid-task, leave `<!-- stopped here: ... -->` under it.

## Context you need
- Stack: Laravel (latest stable, PHP 8.2+), **Livewire 3 + Alpine.js**, Vite + Tailwind, **MySQL**.
- Fully bilingual **Arabic + English** (RTL for `ar`, LTR for `en`); `ar` is the default locale.
- Design system "Majestic Pulse": indigo `#241442`, orange `#FF6B00`, emerald `#00875A`; radii
  `0.75rem`/`1rem`; ambient indigo-tinted shadows; **IBM Plex Sans / IBM Plex Sans Arabic**.

## Tasks
- [ ] Scaffold Laravel (latest stable); configure `.env` for **MySQL**; create the DB.
- [ ] Install & configure **Livewire 3** + **Alpine.js**; Vite + Tailwind.
- [ ] Register the **Google Stitch MCP** (design source):
  ```
  claude mcp add stitch \
    --transport http \
    --header "X-Goog-Api-Key: <STITCH_API_KEY>" \
    https://stitch.googleapis.com/mcp
  ```
  Keep the real key out of git (local MCP config / ignored file), not committed here.
- [ ] Port design tokens into `tailwind.config.js` (colors, radii, shadows, IBM Plex fonts).
- [ ] Direction-aware base layout `resources/views/layouts/app.blade.php`: `dir`/`lang` bound to
      `app()->getLocale()` (RTL+Arabic font for `ar`, LTR+Latin for `en`).
- [ ] Set up `lang/ar/*` + `lang/en/*` and a locale-switch route/middleware (persist to session +
      user profile) so later phases add keys to both files, never hardcoded copy.
- [ ] Unified **header** + **footer** reusable components (logo, centered search, orange "Sell Your
      Ticket", country/city selector, trust badge, currency switcher, AR/EN switcher, account icon;
      footer promo + 4 columns + dark payment/copyright bar).
- [ ] Create the project **`CLAUDE.md`** documenting locked conventions: Money-as-minor-units,
      `CountryContext`, bilingual `lang/ar`+`lang/en` rule, single-source sector codes, private PDF
      disk, Livewire/Blade structure. (The rewritten agents point to this file.)
- [ ] `git init`, `.gitignore`, initial commit.

## Key files
`tailwind.config.js`, `resources/css/app.css`, `resources/views/layouts/app.blade.php`,
`app/View/Components/Header.php` + `Footer.php` (or Livewire components) + their Blade views,
`lang/ar/*`, `lang/en/*`, root `CLAUDE.md`.

## Verify
`php artisan serve` + `npm run dev` boot cleanly; base layout renders RTL in `ar` and LTR in `en`;
locale switcher flips direction; header/footer show on a test page.
