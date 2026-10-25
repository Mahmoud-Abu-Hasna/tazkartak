# Tazkartak — Stitch design exports

Source: Google **Stitch** MCP, project `projects/5782133030668563605`
("منصة تذاكر الفعاليات الخليجية"). 13 reviewed desktop screens.

These are the **visual/structural reference** for building each screen. They use a
Material-3 semantic palette (`primary-container` = `#241442` = `indigo-brand`,
`secondary-container` = `#FF6B00` = `orange-brand`, the tertiary greens = the emerald
trust colour) which is registered once in `resources/css/app.css @theme`, so the markup
maps onto Majestic Pulse without a second Tailwind config.

> **Nafath / National-ID is out of scope** (see `../tasks/phase-2-auth.md`). The Login,
> Register and Sell designs carry Nafath buttons/banners and "حسب الهوية/الإقامة",
> "موثق عبر نفاذ" copy — **strip these** when building and use plain account verification.
> Social login (Google/Apple) is also not in scope (no OAuth configured) — omit it.

## Screens & Stitch resource IDs

Re-pull any file with the Stitch MCP: `download_file(name: "<htmlId>")`.
Screenshots: `download_file(name: "<screenshotId>")`.

| Screen | file here | Stitch screen | htmlId (`projects/5782133030668563605/…`) |
|--------|-----------|---------------|--------------------------------------------|
| Home (desktop) | `home.html` ✅ | `ac796b8786d742aa82243a86ed2c88c6` | `/screens/ac796…/fileEntries/html` |
| Category / دوري روشن | `category-roshn.html` ✅ | `51345a910bd144f5a78f173ec74875c4` | `/screens/51345…/fileEntries/html` |
| Search results | `search-results.html` ✅ | `392511e8bb3548e0b2f498d42b0f511a` | `/files/15036594928623157193` |
| Search — empty | `search-empty.html` ✅ | `e1de1ea51bbd4b48aa7e674403138f28` | `/screens/e1de…/fileEntries/html` |
| User dashboard | `user-dashboard.html` ✅ | `a65c0a81ad1c46a18eb496c873cb888a` | `/files/6142048393231313090` |
| Login | _pending_ | `d49902a9b7ec4dd9b45bac617c68bf5e` | `/files/18292413636239798928` |
| Register | _pending_ | `c3ecfecccd0a48f2a4f71faa4a21b6c4` | `/files/13719308482574689161` |
| Sell ticket (4-step) | _pending_ | `3e2362966a1545d8842c5af9d475158b` | `/files/10637947651915415856` |
| Cart & checkout | _pending_ | `6ead5f5cea62483fb5ec40d602a48825` | `/files/12991940009279868769` |
| Event detail + seat map | _pending_ | `8eae8548001f443d943b8f6e637fee23` | `/files/6297528844458037790` |
| FAQ | _pending_ | `b6dd7c4206544a579f8adfc1fe120a1e` | `/screens/b6dd…/fileEntries/html` |
| About / terms | _pending_ | `0780ba4a3cc4407fbc10d52d46d1c52e` | `/files/7374519084900601100` |
| Contact | _pending_ | `f22346684aa14700957878f2f2e7cedf` | `/files/13982699414728769948` |

✅ = archived here. _pending_ = fetched during build but not yet written to this folder;
re-pull with the htmlId above. (Screenshots live under their own `…/fileEntries/screenshot`
ids and can be pulled the same way.)
