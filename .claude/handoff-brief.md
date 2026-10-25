# "Tazkartak" (تذكرتك) — Project Kickoff Brief for Claude Code / VS Code

## Overview
A Saudi/Gulf ticket resale marketplace, modeled on golden4tic.com and grintahub.com. Marketplace model (not classic seat booking) — users buy and sell tickets from each other; the platform guarantees the transaction via escrow. **Built to support multiple Gulf countries from day one**, not just Saudi Arabia.

## Proposed Tech Stack
- **Backend:** Laravel (latest stable)
- **Frontend:** Livewire + Alpine.js (all-PHP, no separate API layer needed; Alpine covers small interactive bits like the venue seat map and checkout countdown timer)
- **Database:** MySQL/PostgreSQL
- **Payments:** mada, Visa/Mastercard, Apple Pay, Tabby, Tamara (Gulf payment gateways — developer's existing experience covers MyFatoorah/Tap/urpay/UPayments)
- **Identity verification:** standard email/phone + password accounts only. **No Nafath (national ID) verification** — dropped from scope.
- **SMS notifications:** Twilio/Msegat/Tawasol

## Multi-Country Architecture (build from the start)
- Country/city selector in the header is not cosmetic — it must drive: currency, active payment methods, SAR vs other currency formatting, venue/city data, and legal/VAT text.
- Data model: `countries` table (code, name, currency, default_locale) → `cities` belong to a country → `venues` belong to a city.
- Pricing, VAT, and payout rules may differ per country — keep these as per-country config, not hardcoded constants.
- Launch scope can still be Saudi-only, but the schema and service layer must not assume single-country from the start.

## Visual Identity (from Google Stitch — Design System "Majestic Pulse")
- **Colors:** Primary deep indigo/navy (#241442), Secondary orange (#FF6B00) for conversion/offers, Tertiary emerald green (#00875A) for trust/verification.
- **Font:** IBM Plex Sans / IBM Plex Sans Arabic.
- **Corners:** soft rounded (0.75rem for elements, 1rem for cards).
- **Shadows:** ambient indigo-tinted, no harsh drop shadows.
- Language: 100% Arabic UI, full RTL. No English words in the interface (brand names like Visa/Apple Pay are exempt).

## Unified Header Rule (every screen)
"Tazkartak" logo on the right, search field centered, left side: orange "Sell Your Ticket" button, country/city selector (e.g. "🇸🇦 Riyadh ⌄" — switchable between Gulf countries), green "Verified 100%" trust badge, currency switcher, language switcher (AR/EN), account icon.

## Unified Footer Rule (every screen)
1. Promo section: app download (QR + App Store/Google Play).
2. 4 columns: Customer Service & Support, Trust & Safety Center, Explore Events, site logo + "Verified Commercial Registration" and "Entertainment Authority License" badges.
3. Bottom dark bar: payment method icons + copyright.

## Core Business Logic (verified against reference sites)
- **Listing a ticket for sale:** original PDF file only (no photos). Adjacent seats = one listing; separate seats = one listing per ticket.
- **Listing lifecycle:** pending review → accepted → sold, or rejected.
- **Escrow:** buyer's payment stays held by the platform until the buyer's attendance at the event is confirmed, then released to the seller within 48 business hours.
- **Double-use penalty:** 120% fine on the ticket's value if the seller uses or resells the ticket outside the platform after listing it.
- **Guarantee badge text (final, locked):** "ضمان تذكرتك الكامل 100%" ("Tazkartak's Full Guarantee 100%") — use this exact Arabic string everywhere, no variants.
- **Sector code consistency:** seat/sector codes (e.g. R1, G1, G2, B1, B2, A) must match exactly across the interactive venue map, the filter list, and the listings list, and between mobile and desktop.
- **Match naming:** always "Team A ضد Team B" (never an "×" symbol).

## Designed Screens (13 screens, reviewed and approved)
Home, Category/Section, Search (results + empty state), Event Detail + interactive venue map + ticket selection, Cart & Checkout, Sell Your Ticket (4-step form), Login, Register, User Dashboard (orders, listings, profile, rewards), About Us, Contact Us, FAQ.

Note: these designs were produced before identity verification was dropped from scope — any Nafath-specific copy or UI element (e.g. on Login/Register/Sell screens) should be removed or replaced with plain account verification language during build.

HTML/Tailwind code for each screen is available locally on the user's machine (exported Stitch folder), and full prompt text for all 8 design prompts is in the "موجّهات Stitch" tab of this Claude Docs project.

## Design Reference / MCP Note
There is no official Google Stitch MCP connector available. When picking up this project in Claude Code:
- Use the locally exported `code.html` + `screen.png` files per screen as the visual/structural reference (ask the user for the folder path).
- If a Figma or other design MCP becomes available for this project, connect it then — don't block on it.

## Open / Deferred Decisions
1. Whether multi-country goes live at launch or ships Saudi-only first with the architecture ready (see Multi-Country Architecture above).
2. Daily usage-limit monitoring during long Claude Code build sessions — see phases-and-tasks.md for how work is chunked to make pausing/resuming safe.

See **phases-and-tasks.md** in this project for the phased build plan and task breakdown.
