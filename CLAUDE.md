# Tazkartak (تذكرتك) — Project Conventions

Tazkartak is a Gulf **ticket-resale marketplace** (escrow-guaranteed, peer-to-peer). This file is
the source of truth for conventions; the `.claude/agents/*` subagents point here. For scope and
business rules see `.claude/handoff-brief.md`; for the phased task lists see `.claude/tasks/` (index:
`.claude/phases-and-tasks.md`). Full approved plan lives outside the repo in the user's plans dir.

## Stack
- **Laravel 13**, **PHP 8.3+**, **Livewire 4** + **Alpine.js** (Alpine ships with Livewire — don't
  install it separately). Server-rendered; **no separate REST/mobile API**.
- **Tailwind v4** via `@tailwindcss/vite` — design tokens live in `resources/css/app.css` under
  `@theme` (there is **no `tailwind.config.js`** in Tailwind 4).
- **MySQL** in Phase 1+ (Phase 0 bootstraps on SQLite). Vite for assets.

## Locked conventions
- **Money = integer minor units + currency code**, always via `app/Support/Money.php`. Never floats,
  never a decimal column for money, never trust a client-supplied amount.
- **Country-driven context** via `app/Services/CountryContext.php`: currency, formatting, active
  payment methods, VAT rate, and visible cities/venues/events all come from the `countries` row.
  Never hardcode a currency symbol, VAT rate, SAR-only assumption, or payment-method list.
- **Bilingual Arabic + English.** `ar` is the default locale (`.env APP_LOCALE=ar`), `en` fallback.
  **No hardcoded UI strings** in PHP or Blade — every string lives in `lang/ar/*` **and** `lang/en/*`
  and is read via `__()`/`@lang`. When you add a string, add the key to **both** locale files.
  Direction is bound to the active locale: `dir="rtl"` for `ar`, `dir="ltr"` for `en` (see the base
  layout). Locale resolves via `App\Http\Middleware\SetLocale` (user preference → session → default)
  and is switched via the `locale.switch` route.
- **Single-source sector codes.** Seat/sector codes (R1, G1, G2, B1, B2, A…) live once in
  `event_sectors` and are read from there by the venue map, filter list, and listings list. They
  must be identical across those views and across mobile + desktop. Never duplicate/relabel them.
- **Listing lifecycle** (`pending review → accepted → sold`, or `rejected`) and **escrow** (hold on
  payment → release to seller only after confirmed attendance, within a 48-business-hour window)
  are modeled with explicit, guarded state transitions. Ledger/`transactions` writes happen
  **atomically** with the order-state change (DB transaction). The **120% double-use penalty** path
  must stay detectable.
- **Payments** go through a `PaymentGateway` interface (`app/Services/Payments/*`); MyFatoorah is the
  default sandbox driver. Verify gateway callbacks server-side.
- **Ticket PDFs** are stored on a **private** disk, never public; every read is ownership-gated.
- **Guarantee badge** renders the locked Arabic `ضمان تذكرتك الكامل 100%` (and the agreed English
  counterpart) — one reusable component, no variants. Current English wording placeholder:
  "Tazkartak's Full Guarantee 100%" (confirm with the user).

## Design system — "Majestic Pulse"
Tokens in `resources/css/app.css @theme`: primary indigo `#241442` (`indigo-brand`), secondary
orange `#FF6B00` (`orange-brand`, conversion/offers), tertiary emerald `#00875A` (`emerald-brand`,
trust); radii `--radius-element` 0.75rem / `--radius-card` 1rem; ambient indigo-tinted shadows
(`shadow-ambient`); fonts **IBM Plex Sans / IBM Plex Sans Arabic** (loaded via Vite bunny fonts).
Unified **header** + **footer** (`resources/views/components/header.blade.php` / `footer.blade.php`)
appear on every screen. Per-screen designs come from the **Google Stitch MCP** (`stitch`); frontend
work must also use the `impeccable` / `ui-ux-pro-max` / `frontend-design` skills.

## Actors
One `users` table: `is_buyer` / `is_seller` role flags (both allowed) + an **admin/staff** flag for
the internal panel. No Drivers/Stores. The admin panel's theme is a **decision gate** — chosen with
the user before any admin UI is built (`.claude/tasks/phase-a-admin.md`).

## Working discipline
Work one phase at a time from `.claude/tasks/`. Commit after each completed task; keep that phase
file's checkboxes current; leave `<!-- stopped here: ... -->` notes if you stop mid-task.
