@php
    // Error pages render outside the web middleware stack (no DB, no Livewire), so
    // resolve the locale defensively: session value if a session exists, else default.
    $sessionLocale = null;
    try { $sessionLocale = request()->hasSession() ? request()->session()->get('locale') : null; } catch (\Throwable $e) {}
    $locale = in_array($sessionLocale, ['ar', 'en'], true) ? $sessionLocale : app()->getLocale();
    app()->setLocale($locale);
    $rtl = $locale === 'ar';
    $homeUrl = url('/');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __("errors.$code.title") }} · {{ __('errors.brand') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;600;700&family=IBM+Plex+Sans+Arabic:wght@400;600;700&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,1,0&display=swap">
    {{-- Self-contained styles: must render even if the Vite build is missing or the app is degraded. --}}
    <style>
        :root { --indigo:#241442; --indigo-deep:#1a0e30; --orange:#ff6b00; --emerald:#00875a; --emerald-soft:#71dba6; --paper:#fdf7ff; --lilac:#d1bdf6; }
        *,*::before,*::after { box-sizing:border-box; }
        html,body { margin:0; min-height:100%; }
        body { min-height:100dvh; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:2rem; padding:1.5rem 1rem;
            font-family:'IBM Plex Sans','IBM Plex Sans Arabic',system-ui,sans-serif; color:var(--paper); -webkit-font-smoothing:antialiased;
            background:radial-gradient(60rem 40rem at 50% -10%, #3a2168 0%, transparent 60%), var(--indigo-deep); }
        html[dir=rtl] body { font-family:'IBM Plex Sans Arabic','IBM Plex Sans',system-ui,sans-serif; }
        .brand { display:flex; align-items:center; gap:.5rem; color:var(--paper); text-decoration:none; font-weight:700; font-size:1.5rem; letter-spacing:-.01em; }
        .brand .mark { width:2.25rem; height:2.25rem; border-radius:.75rem; background:var(--orange); display:grid; place-items:center; }
        .brand .mark span { font-family:'Material Symbols Outlined'; font-size:1.375rem; color:#fff; font-variation-settings:'FILL' 1; }
        /* The ticket: the error code is the admission number. Notches + perforation split main and stub. */
        .ticket { position:relative; width:100%; max-width:42rem; display:grid; grid-template-columns:1fr; background:var(--paper); color:var(--indigo);
            border-radius:1rem; box-shadow:0 30px 60px -20px rgb(0 0 0 / .55); overflow:hidden; animation:rise .5s cubic-bezier(.2,.8,.2,1) both; }
        .main { padding:2rem 1.5rem 1.75rem; display:flex; flex-direction:column; gap:1rem; }
        .stub { position:relative; background:var(--indigo); color:var(--paper); padding:1.5rem; display:flex; align-items:center; justify-content:space-between; gap:1rem;
            border-block-start:2px dashed rgb(36 20 66 / .35); }
        .stub::before,.stub::after { content:''; position:absolute; inset-block-start:-.9rem; width:1.8rem; height:1.8rem; border-radius:50%; background:var(--indigo-deep); }
        .stub::before { inset-inline-start:-.9rem; } .stub::after { inset-inline-end:-.9rem; }
        .eyebrow { display:inline-flex; align-items:center; gap:.5rem; font-size:.75rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--emerald); }
        html[dir=rtl] .eyebrow { letter-spacing:0; text-transform:none; font-size:.8125rem; }
        .eyebrow i { width:.5rem; height:.5rem; border-radius:50%; background:var(--emerald); }
        .icon { font-family:'Material Symbols Outlined'; font-style:normal; font-size:2.5rem; color:var(--orange); font-variation-settings:'FILL' 1; line-height:1; }
        h1 { margin:0; font-size:1.75rem; line-height:1.25; font-weight:700; letter-spacing:-.01em; text-wrap:balance; }
        p { margin:0; font-size:1rem; line-height:1.65; color:#49454e; max-width:34rem; text-wrap:pretty; }
        .code { font-weight:700; font-size:4.5rem; line-height:1; letter-spacing:-.04em; font-variant-numeric:tabular-nums; color:var(--orange); direction:ltr; unicode-bidi:isolate; }
        .code small { display:block; font-size:.6875rem; letter-spacing:.14em; text-transform:uppercase; font-weight:600; color:var(--lilac); margin-block-end:.25rem; }
        html[dir=rtl] .code small { letter-spacing:0; text-transform:none; font-size:.8125rem; }
        .guarantee { display:inline-flex; align-items:center; gap:.375rem; font-size:.8125rem; font-weight:600; color:var(--emerald-soft); text-align:start; }
        .guarantee span { font-family:'Material Symbols Outlined'; font-size:1.125rem; font-variation-settings:'FILL' 1; }
        .actions { display:flex; flex-wrap:wrap; gap:.75rem; margin-block-start:.5rem; }
        .btn { display:inline-flex; align-items:center; justify-content:center; gap:.5rem; min-height:2.75rem; padding:0 1.25rem; border-radius:.75rem; font:inherit; font-weight:700; font-size:.9375rem;
            text-decoration:none; border:2px solid transparent; cursor:pointer; transition:background-color .2s, border-color .2s, transform .2s; }
        .btn .m { font-family:'Material Symbols Outlined'; font-size:1.25rem; font-weight:400; line-height:1; }
        .btn-primary { background:var(--orange); color:#fff; } .btn-primary:hover { background:#e85f00; }
        .btn-ghost { background:transparent; color:var(--indigo); border-color:rgb(36 20 66 / .25); } .btn-ghost:hover { border-color:var(--indigo); background:rgb(36 20 66 / .05); }
        .btn:focus-visible { outline:3px solid var(--indigo); outline-offset:2px; }
        .btn:active { transform:scale(.98); }
        @media (min-width:640px) {
            .ticket { grid-template-columns:1fr 13rem; }
            .main { padding:2.5rem 2.25rem; }
            .stub { flex-direction:column; justify-content:center; text-align:center; border-block-start:0; border-inline-start:2px dashed rgb(36 20 66 / .35); padding:2rem 1rem; }
            .stub::before,.stub::after { inset-inline-start:auto; inset-inline-end:auto; inset-block-start:auto; }
            .stub::before { inset-block-start:-.9rem; inset-inline-start:-.9rem; border-start-start-radius:50%; }
            .stub::after { inset-block-end:-.9rem; inset-block-start:auto; inset-inline-start:-.9rem; inset-inline-end:auto; }
            .code { font-size:5.5rem; } h1 { font-size:2rem; }
            .guarantee { justify-content:center; }
        }
        @keyframes rise { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:none; } }
        @media (prefers-reduced-motion:reduce) { .ticket { animation:none; } .btn { transition:none; } }
    </style>
</head>
<body>
    <a href="{{ $homeUrl }}" class="brand" aria-label="{{ __('errors.brand') }}">
        <span class="mark" aria-hidden="true"><span>confirmation_number</span></span>{{ __('errors.brand') }}
    </a>

    <main class="ticket" role="main">
        <section class="main">
            <i class="icon" aria-hidden="true">{{ $icon }}</i>
            <span class="eyebrow"><i></i>{{ __('errors.error_label') }} {{ $code }}</span>
            <h1>{{ __("errors.$code.title") }}</h1>
            <p>{{ __("errors.$code.message") }}</p>
            <div class="actions">
                <a href="{{ $homeUrl }}" class="btn btn-primary"><span class="m" aria-hidden="true">home</span>{{ __('errors.home') }}</a>
                @if (! empty($retry))
                    <button type="button" class="btn btn-ghost" onclick="location.reload()"><span class="m" aria-hidden="true">refresh</span>{{ __('errors.retry') }}</button>
                @else
                    <button type="button" class="btn btn-ghost" onclick="history.length > 1 ? history.back() : (location.href='{{ $homeUrl }}')"><span class="m" aria-hidden="true">{{ $rtl ? 'arrow_forward' : 'arrow_back' }}</span>{{ __('errors.back') }}</button>
                @endif
            </div>
        </section>
        <aside class="stub" aria-hidden="true">
            <div class="code"><small>{{ __('errors.error_label') }}</small>{{ $code }}</div>
            <div class="guarantee"><span>verified_user</span>{{ __('errors.guarantee') }}</div>
        </aside>
    </main>
</body>
</html>
