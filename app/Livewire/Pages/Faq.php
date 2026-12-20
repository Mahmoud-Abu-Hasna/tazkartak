<?php

namespace App\Livewire\Pages;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Faq extends Component
{
    public function render()
    {
        return view('livewire.pages.faq', [
            'items' => __('pages.faq.items'),
            'cats' => __('pages.faq.cats'),
        ])->title(__('pages.faq.title').' — '.__('layout.brand'))
            ->layoutData(['description' => __('seo.faq')]);
    }
}
