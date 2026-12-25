import './pwa';

// Top "line loader" for in-app transitions.
//
// Livewire's built-in wire:navigate progress bar only shows for page
// navigations. Moving between "inner pages" is often a Livewire AJAX action
// (wire:click, form submit) which never triggers that bar. This single bar
// reacts to BOTH wire:navigate page changes AND in-page Livewire AJAX
// requests, so the same branded line shows everywhere — public site and admin.
// Livewire's own bar is disabled in config/livewire.php so they don't double up.
(() => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let bar = null;
    let trickle = null;
    let watchdog = null;
    let pending = 0;

    const ensure = () => {
        if (bar && document.documentElement.contains(bar)) return bar;
        // Appended to <html> (not <body>) so it survives the body morph that
        // wire:navigate performs on every page change.
        bar = document.createElement('div');
        bar.id = 'app-progress';
        bar.setAttribute('aria-hidden', 'true');
        document.documentElement.appendChild(bar);
        return bar;
    };

    const setWidth = (pct) => { ensure().style.width = pct + '%'; };

    const begin = () => {
        const el = ensure();
        el.classList.remove('is-done');
        el.classList.add('is-active');
        let n = 8;
        setWidth(n);
        if (reduce) { setWidth(90); return; }
        clearInterval(trickle);
        trickle = setInterval(() => {
            n += Math.max(0.5, (92 - n) * 0.12);
            if (n >= 92) { n = 92; clearInterval(trickle); }
            setWidth(n);
        }, 240);
    };

    const start = () => {
        pending++;
        if (pending === 1) begin();
        clearTimeout(watchdog);
        watchdog = setTimeout(reset, 15000); // never leave the bar stuck
    };

    const finish = () => {
        clearInterval(trickle);
        clearTimeout(watchdog);
        const el = ensure();
        setWidth(100);
        el.classList.add('is-done');
        setTimeout(() => {
            if (pending > 0) return; // a new request started during the fade
            el.classList.remove('is-active', 'is-done');
            setWidth(0);
        }, 320);
    };

    const done = () => {
        if (pending > 0) pending--;
        if (pending === 0) finish();
    };

    const reset = () => { pending = 0; finish(); };

    // wire:navigate page changes.
    document.addEventListener('livewire:navigate', start);
    document.addEventListener('livewire:navigated', reset); // page swapped: force-settle

    // In-page Livewire AJAX actions (wire:click, form submits, polling, etc.).
    const hookRequests = () => {
        window.Livewire.hook('request', ({ respond, fail }) => {
            start();
            respond(() => done());
            fail(() => done());
        });
    };
    if (window.Livewire) hookRequests();
    else document.addEventListener('livewire:init', hookRequests);
})();
