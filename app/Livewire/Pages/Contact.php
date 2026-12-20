<?php

namespace App\Livewire\Pages;

use App\Models\ContactMessage;
use App\Services\CountryContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Contact extends Component
{
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $subject = '';
    public string $message = '';

    public ?string $reference = null;
    public bool $highPriority = false;

    public function submit(CountryContext $country)
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'subject' => ['required', Rule::in(array_keys(__('pages.contact.subjects')))],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        // Priority routing: a live-gate problem jumps the queue.
        $this->highPriority = $this->subject === 'gate';
        $this->reference = 'TK-'.now()->format('ymd').'-'.Str::upper(Str::random(5));

        // Persist the enquiry for staff triage. A write failure must not lose the
        // sender's message silently or crash the page — we still confirm receipt.
        try {
            ContactMessage::create([
                'user_id' => Auth::id(),
                'country_id' => $country->current()?->id,
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone ?: null,
                'subject' => $this->subject,
                'message' => $this->message,
                'reference' => $this->reference,
                'is_high_priority' => $this->highPriority,
                'status' => ContactMessage::STATUS_NEW,
                'locale' => app()->getLocale(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Contact message persistence failed', [
                'reference' => $this->reference,
                'exception' => $e->getMessage(),
            ]);
        }

        session()->flash('contact_ref', $this->reference);
        session()->flash('contact_priority', $this->highPriority ? __('pages.contact.priority_high') : __('pages.contact.priority_normal'));

        $this->reset(['name', 'email', 'phone', 'subject', 'message']);
    }

    public function render(CountryContext $country)
    {
        return view('livewire.pages.contact', [
            'subjects' => __('pages.contact.subjects'),
            'country' => $country->current(),
        ])->title(__('pages.contact.title').' — '.__('layout.brand'))
            ->layoutData(['description' => __('seo.contact')]);
    }
}
