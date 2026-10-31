@php($locale = app()->getLocale())
<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">

    @if ($done)
        <div class="mx-auto flex max-w-xl flex-col items-center gap-space-md rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-xl text-center shadow-sm">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-tertiary-container text-tertiary-fixed-dim">
                <span class="material-symbols-outlined text-[36px]" style="font-variation-settings:'FILL' 1;">task_alt</span>
            </div>
            <h1 class="text-headline-md font-headline-md font-bold text-primary">{{ __('sell.success_t') }}</h1>
            <p class="max-w-md text-body-md font-body-md text-on-surface-variant">{{ __('sell.success_d') }}</p>
            <div class="flex flex-wrap items-center justify-center gap-space-sm">
                <a href="{{ route('dashboard', ['tab' => 'listings']) }}" wire:navigate class="flex h-11 items-center gap-space-xs rounded-xl bg-primary-container px-space-lg text-title-md font-title-md text-on-primary transition-colors hover:bg-primary">
                    <span class="material-symbols-outlined text-[20px]">dashboard</span>{{ __('sell.go_dashboard') }}
                </a>
                <button wire:click="$set('done', false)" onclick="window.scrollTo(0,0)" class="flex h-11 items-center gap-space-xs rounded-xl bg-surface-container px-space-lg text-title-md font-title-md text-primary transition-colors hover:bg-surface-container-high">
                    <span class="material-symbols-outlined text-[20px]">add</span>{{ __('sell.sell_another') }}
                </button>
            </div>
        </div>
    @else
        {{-- Header --}}
        <div class="flex flex-col gap-space-xs">
            <div class="inline-flex w-fit items-center gap-space-xs text-label-md font-label-md text-secondary-container">
                <span class="material-symbols-outlined text-[18px]">verified_user</span><span>{{ __('sell.subtitle') }}</span>
            </div>
            <h1 class="text-headline-lg font-headline-lg font-bold tracking-tight text-primary">{{ __('sell.title') }}</h1>
        </div>

        {{-- Stepper --}}
        <div class="grid grid-cols-2 gap-space-sm md:grid-cols-4">
            @foreach (['event', 'details', 'upload', 'review'] as $i => $key)
                @php($n = $i + 1)
                <div class="flex items-center gap-space-sm rounded-xl p-space-sm {{ $step === $n ? 'bg-primary-container text-on-primary shadow-sm' : 'bg-surface-container-lowest' }}">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $step > $n ? 'bg-primary-container text-on-primary' : ($step === $n ? 'bg-secondary-container text-on-secondary' : 'bg-surface-dim text-on-surface-variant') }}">
                        @if ($step > $n)
                            <span class="material-symbols-outlined text-[20px]" style="font-variation-settings:'FILL' 1;">check</span>
                        @else
                            <span class="text-label-md font-label-md font-bold">{{ $n }}</span>
                        @endif
                    </div>
                    <div class="flex min-w-0 flex-col">
                        <span class="text-label-sm font-label-sm {{ $step === $n ? 'text-primary-fixed-dim' : 'text-on-surface-variant' }}">{{ __('sell.steps.'.$key) }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-12">
            {{-- Steps --}}
            <div class="flex flex-col gap-space-lg lg:col-span-8">
                <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">

                    {{-- STEP 1 --}}
                    @if ($step === 1)
                        <h2 class="mb-space-md text-title-md font-title-md font-bold text-primary-container">{{ __('sell.step1_title') }}</h2>
                        @if ($events->isEmpty())
                            <p class="rounded-xl bg-surface-container-low p-space-md text-body-md font-body-md text-on-surface-variant">{{ __('sell.no_events') }}</p>
                        @else
                            <div class="flex flex-col gap-space-xs">
                                <select wire:model.live="event_id" class="h-12 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('event_id') ring-2 ring-error @enderror">
                                    <option value="">{{ __('sell.choose_event') }}</option>
                                    @foreach ($events as $ev)
                                        <option value="{{ $ev->id }}">{{ $ev->country?->flag }} {{ $ev->title }} — {{ $ev->starts_at?->locale($locale)->isoFormat('D MMM YYYY') }}</option>
                                    @endforeach
                                </select>
                                @error('event_id') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    @endif

                    {{-- STEP 2 --}}
                    @if ($step === 2 && $event)
                        <h2 class="mb-space-md text-title-md font-title-md font-bold text-primary-container">{{ __('sell.step2_title') }}</h2>
                        <div class="flex flex-col gap-space-md">
                            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                                <div class="flex flex-col gap-space-xs">
                                    <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('sell.sector') }}</label>
                                    <select wire:model="event_sector_id" class="h-12 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('event_sector_id') ring-2 ring-error @enderror">
                                        <option value="">{{ __('sell.choose_sector') }}</option>
                                        @foreach ($event->sectors as $s)
                                            <option value="{{ $s->id }}">{{ $s->code }} — {{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('event_sector_id') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="flex flex-col gap-space-xs">
                                    <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('sell.price_per_ticket') }} ({{ $event->country?->currency_code }})</label>
                                    <input wire:model="price" type="number" min="1" step="0.01" class="h-12 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('price') ring-2 ring-error @enderror">
                                    @error('price') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="flex flex-col gap-space-xs">
                                    <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('sell.quantity') }}</label>
                                    <input wire:model.live="quantity" type="number" min="1" max="10" class="h-12 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('quantity') ring-2 ring-error @enderror">
                                    @error('quantity') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="flex flex-col gap-space-xs">
                                    <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('sell.seat_info') }}</label>
                                    <input wire:model="seat_info" type="text" maxlength="120" placeholder="{{ __('sell.seat_info_ph') }}" class="h-12 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                                </div>
                            </div>

                            @if ($quantity > 1)
                                <label class="flex cursor-pointer select-none items-start justify-between gap-space-sm rounded-xl bg-surface-container-low p-space-md">
                                    <span class="flex flex-col">
                                        <span class="text-body-md font-body-md font-semibold text-on-surface">{{ __('sell.adjacent_q') }}</span>
                                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('sell.adjacent_hint') }}</span>
                                    </span>
                                    <input wire:model.live="is_adjacent" type="checkbox" class="mt-1 h-5 w-5 shrink-0 rounded accent-secondary-container">
                                </label>
                            @endif
                        </div>
                    @endif

                    {{-- STEP 3 --}}
                    @if ($step === 3)
                        <h2 class="mb-space-md text-title-md font-title-md font-bold text-primary-container">{{ __('sell.step3_title') }}</h2>
                        <div class="mb-space-md flex items-start gap-space-sm rounded-xl bg-secondary-fixed p-space-md text-on-secondary-fixed">
                            <span class="material-symbols-outlined text-[24px] shrink-0 text-secondary" style="font-variation-settings:'FILL' 1;">warning</span>
                            <div class="flex flex-col gap-0.5">
                                <span class="text-title-md font-title-md font-bold text-secondary">{{ __('sell.pdf_warning_t') }}</span>
                                <span class="text-body-md font-body-md leading-relaxed text-on-secondary-fixed-variant">{{ __('sell.pdf_warning_d') }}</span>
                            </div>
                        </div>
                        <div class="flex flex-col gap-space-md">
                            @for ($i = 0; $i < $this->listingsCount(); $i++)
                                <div class="flex flex-col gap-space-xs rounded-xl border-2 border-dashed border-outline-variant p-space-md">
                                    <label class="flex items-center justify-between text-label-md font-label-md font-semibold text-on-surface">
                                        <span>{{ __('sell.ticket_n', ['n' => $i + 1]) }}</span>
                                        @if (isset($pdfs[$i]) && $pdfs[$i])
                                            <span class="inline-flex items-center gap-1 text-label-sm font-label-sm text-on-tertiary-fixed-variant">
                                                <span class="material-symbols-outlined text-[16px]">check_circle</span>{{ __('sell.uploaded') }}
                                            </span>
                                        @endif
                                    </label>
                                    <div class="flex items-center gap-space-sm">
                                        <span class="material-symbols-outlined text-[28px] text-primary-container">picture_as_pdf</span>
                                        <input type="file" wire:model="pdfs.{{ $i }}" accept="application/pdf"
                                               class="w-full text-body-md text-on-surface-variant file:me-3 file:rounded-lg file:border-0 file:bg-primary-container file:px-3 file:py-2 file:text-label-md file:font-bold file:text-on-primary">
                                    </div>
                                    <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('sell.dropzone_hint') }}</p>
                                    @error("pdfs.$i") <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                                </div>
                            @endfor
                            @error('pdfs') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    {{-- STEP 4 --}}
                    @if ($step === 4 && $event)
                        <h2 class="mb-space-md text-title-md font-title-md font-bold text-primary-container">{{ __('sell.step4_title') }}</h2>
                        <dl class="grid grid-cols-1 gap-space-sm sm:grid-cols-2">
                            @php($sector = $event->sectors->firstWhere('id', $event_sector_id))
                            <div class="rounded-xl bg-surface-container-low p-space-md"><dt class="text-label-sm font-label-sm text-outline">{{ __('sell.summary_event') }}</dt><dd class="text-title-md font-title-md font-semibold text-on-surface">{{ $event->title }}</dd></div>
                            <div class="rounded-xl bg-surface-container-low p-space-md"><dt class="text-label-sm font-label-sm text-outline">{{ __('sell.summary_sector') }}</dt><dd class="text-title-md font-title-md font-semibold text-on-surface">{{ $sector?->code }} — {{ $sector?->name }}</dd></div>
                            <div class="rounded-xl bg-surface-container-low p-space-md"><dt class="text-label-sm font-label-sm text-outline">{{ __('sell.summary_price') }}</dt><dd class="text-title-md font-title-md font-semibold text-secondary-container">{{ number_format((float) $price, 2) }} {{ $event->country?->currency_code }}</dd></div>
                            <div class="rounded-xl bg-surface-container-low p-space-md"><dt class="text-label-sm font-label-sm text-outline">{{ __('sell.summary_qty') }}</dt><dd class="text-title-md font-title-md font-semibold text-on-surface">{{ $quantity }}</dd></div>
                            <div class="rounded-xl bg-surface-container-low p-space-md sm:col-span-2 flex items-center justify-between">
                                <div><dt class="text-label-sm font-label-sm text-outline">{{ __('sell.summary_listings') }}</dt><dd class="text-title-md font-title-md font-semibold text-on-surface">{{ $this->listingsCount() }}</dd></div>
                                <span class="rounded-full px-3 py-1 text-label-md font-label-md font-bold {{ ($is_adjacent && $quantity > 1) ? 'bg-tertiary-fixed/40 text-on-tertiary-fixed-variant' : 'bg-surface-container-high text-on-surface-variant' }}">
                                    {{ ($is_adjacent && $quantity > 1) ? __('sell.adjacent_badge') : __('sell.separate_badge') }}
                                </span>
                            </div>
                        </dl>

                        {{-- Seller payout (our model: seller keeps the full asking price; buyer pays the fee) --}}
                        <div class="mt-space-md flex flex-col gap-space-xs rounded-xl bg-surface-container-high p-space-md">
                            <div class="flex items-center justify-between gap-space-sm">
                                <span class="flex items-center gap-space-xs text-title-md font-title-md font-bold text-primary-container">
                                    <span class="material-symbols-outlined text-[22px] text-secondary-container">payments</span>{{ __('sell.payout_label') }}
                                </span>
                                <span class="text-headline-sm font-headline-sm font-bold text-secondary-container">{{ number_format((float) $price * (int) $quantity, 2) }} {{ $event->country?->currency_code }}</span>
                            </div>
                            <span class="text-label-sm font-label-sm leading-relaxed text-on-surface-variant">{{ __('sell.payout_note') }}</span>
                        </div>

                        <div class="mt-space-md flex items-start gap-space-md rounded-xl bg-surface-container-highest p-space-md">
                            <span class="material-symbols-outlined text-[24px] shrink-0 text-primary-container">gavel</span>
                            <div class="flex flex-col gap-0.5">
                                <span class="text-title-md font-title-md font-bold text-primary-container">{{ __('sell.penalty_t') }}</span>
                                <span class="text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ __('sell.penalty_d') }}</span>
                            </div>
                        </div>
                    @endif

                    {{-- Nav --}}
                    <div class="mt-space-lg flex items-center justify-between gap-space-sm">
                        @if ($step > 1)
                            <button wire:click="back" type="button" class="flex h-11 items-center gap-space-xs rounded-xl bg-surface-container px-space-md text-title-md font-title-md font-semibold text-primary transition-colors hover:bg-surface-container-high">
                                <span class="material-symbols-outlined text-[20px]">{{ $locale === 'ar' ? 'arrow_forward' : 'arrow_back' }}</span>{{ __('sell.back') }}
                            </button>
                        @else <span></span> @endif

                        @if ($step < 4)
                            <button wire:click="nextStep" type="button" @if ($step === 1 && $events->isEmpty()) disabled @endif
                                    class="flex h-11 items-center gap-space-xs rounded-xl bg-secondary-container px-space-lg text-title-md font-title-md font-bold text-on-secondary transition-colors hover:bg-secondary disabled:opacity-50">
                                {{ __('sell.next') }}<span class="material-symbols-outlined text-[20px]">{{ $locale === 'ar' ? 'arrow_back' : 'arrow_forward' }}</span>
                            </button>
                        @else
                            <button wire:click="submit" wire:loading.attr="disabled" wire:target="submit,pdfs"
                                    class="flex h-11 items-center gap-space-xs rounded-xl bg-secondary-container px-space-lg text-title-md font-title-md font-bold text-on-secondary transition-colors hover:bg-secondary disabled:opacity-60">
                                <span class="material-symbols-outlined text-[20px]">publish</span>
                                <span wire:loading.remove wire:target="submit">{{ __('sell.submit') }}</span>
                                <span wire:loading wire:target="submit">…</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Sidebar: guarantee + reassurance --}}
            <div class="flex flex-col gap-space-md lg:col-span-4">
                <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                    <x-guarantee-badge size="md" class="mb-space-md" />
                    <div class="flex flex-col gap-space-md">
                        @foreach ([['verified', 'home.trust1'], ['lock_reset', 'home.trust2'], ['bolt', 'home.trust3']] as [$icon, $k])
                            <div class="flex items-start gap-space-sm">
                                <span class="material-symbols-outlined text-[22px] text-on-tertiary-container">{{ $icon }}</span>
                                <div class="flex flex-col">
                                    <span class="text-body-md font-body-md font-bold text-on-surface">{{ __("browse.{$k}_t") }}</span>
                                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __("browse.{$k}_d") }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
