<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The locked Tazkartak guarantee badge — renders `ضمان تذكرتك الكامل 100%`
 * (and the agreed English counterpart) from a single source. No variants of
 * the wording are permitted anywhere in the app.
 */
class GuaranteeBadge extends Component
{
    public function __construct(
        /** sm | md | lg */
        public string $size = 'md',
    ) {}

    public function render(): View
    {
        return view('components.guarantee-badge');
    }
}
