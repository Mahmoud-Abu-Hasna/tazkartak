<?php

namespace App\Livewire\Sell;

use App\Models\Event;
use App\Models\Listing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class Wizard extends Component
{
    use WithFileUploads;

    public int $step = 1;

    // Step 1
    public ?int $event_id = null;

    // Step 2
    public ?int $event_sector_id = null;
    public ?float $price = null;
    public int $quantity = 1;
    public bool $is_adjacent = false;
    public string $seat_info = '';

    // Step 3 — one PDF per listing produced (see listingsCount()).
    public array $pdfs = [];

    public bool $done = false;

    /** Separate seats → one listing per ticket; adjacent (or single) → one listing. */
    public function listingsCount(): int
    {
        return ($this->is_adjacent || $this->quantity <= 1) ? 1 : $this->quantity;
    }

    public function selectedEvent(): ?Event
    {
        return $this->event_id
            ? Event::with(['sectors', 'venue.city', 'country', 'category'])->find($this->event_id)
            : null;
    }

    protected function rulesForStep(int $step): array
    {
        return match ($step) {
            1 => ['event_id' => ['required', 'exists:events,id']],
            2 => [
                // The sector must belong to the chosen event (single-source sector codes).
                'event_sector_id' => ['required', Rule::exists('event_sectors', 'id')->where('event_id', $this->event_id)],
                'price' => ['required', 'numeric', 'min:1'],
                'quantity' => ['required', 'integer', 'min:1', 'max:10'],
                'is_adjacent' => ['boolean'],
                'seat_info' => ['nullable', 'string', 'max:120'],
            ],
            3 => [
                'pdfs' => ['required', 'array', 'size:'.$this->listingsCount()],
                'pdfs.*' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:15360'],
            ],
            default => [],
        };
    }

    public function nextStep(): void
    {
        $this->validate($this->rulesForStep($this->step));

        // Keep the PDF slot count in sync before the upload step.
        if ($this->step === 2) {
            $this->pdfs = array_fill(0, $this->listingsCount(), null);
        }

        $this->step = min($this->step + 1, 4);
    }

    public function back(): void
    {
        $this->step = max($this->step - 1, 1);
    }

    public function submit()
    {
        $this->validate($this->rulesForStep(2) + $this->rulesForStep(3));

        $event = $this->selectedEvent();
        abort_unless($event && Event::published()->upcoming()->whereKey($event->id)->exists(), 404);

        $exponent = (int) ($event->country?->currency_exponent ?? 2);
        $priceMinor = (int) round($this->price * (10 ** $exponent));
        $currency = $event->country?->currency_code ?? config('app.default_currency', 'SAR');
        $count = $this->listingsCount();
        $perListingQty = $this->is_adjacent ? $this->quantity : 1;
        $seatAr = $this->seat_info ?: null;

        // PDFs are written inside the transaction; track them so a rollback never leaves orphans.
        $storedPaths = [];

        try {
            DB::transaction(function () use ($event, $count, $perListingQty, $priceMinor, $currency, $seatAr, &$storedPaths) {
                for ($i = 0; $i < $count; $i++) {
                    $path = $this->pdfs[$i]->store("event-{$event->id}", 'tickets');
                    $storedPaths[] = $path;

                    Listing::create([
                        'event_id' => $event->id,
                        'event_sector_id' => $this->event_sector_id,
                        'seller_id' => Auth::id(),
                        'quantity' => $perListingQty,
                        'is_adjacent' => $perListingQty > 1 && $this->is_adjacent,
                        'price_minor' => $priceMinor,
                        'currency' => $currency,
                        // seat_info is ONE free-text field (user-entered, not translatable): both
                        // locale columns receive the same text on purpose.
                        'seat_info_ar' => $seatAr,
                        'seat_info_en' => $seatAr,
                        'pdf_path' => $path,
                        'status' => Listing::STATUS_PENDING,
                    ]);
                }

                // Becoming a seller the first time you list.
                if (! Auth::user()->is_seller) {
                    Auth::user()->forceFill(['is_seller' => true])->save();
                }
            });
        } catch (\Throwable $e) {
            if ($storedPaths) {
                Storage::disk('tickets')->delete($storedPaths);
            }

            throw $e;
        }

        $this->done = true;
    }

    public function render()
    {
        return view('livewire.sell.wizard', [
            'events' => Event::published()->upcoming()->with('country')->orderBy('starts_at')->get(),
            'event' => $this->selectedEvent(),
        ])->title(__('sell.title').' — '.__('layout.brand'))
            ->layoutData(['description' => __('seo.sell')]);
    }
}
