@props(['compact' => false])
@php($locale = app()->getLocale())
{{-- Country + city switcher. Rendered on the desktop top bar and (compact) on the
     mobile/tablet slim bar. Depends on ctx* data shared by the header View composer. --}}
@if ($ctxCountry)
    @php($currentCity = $ctxCityId ? $ctxCities->firstWhere('id', $ctxCityId) : null)
    {{-- Compact (mobile) selector sits at the bar's inline-end, so its panel must anchor
         to the end edge and open inward; the desktop instance keeps its locale-based side. --}}
    @php($dropAlign = $compact ? 'end-0' : ($locale === 'ar' ? 'start-0' : 'end-0'))
    <div x-data="{ open: false }" {{ $attributes->merge(['class' => 'relative']) }}>
        <button type="button" @click="open = !open" @click.outside="open = false"
                class="flex items-center gap-1 rounded-lg px-2 py-1 text-body-md text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-on-surface"
                :aria-expanded="open" title="{{ __('layout.header.country_city') }}">
            <span class="text-[16px]">{{ $ctxCountry->flag }}</span>
            <span class="font-medium {{ $compact ? 'hidden sm:inline' : '' }}">{{ $currentCity?->name ?? $ctxCountry->name }}</span>
            <span class="material-symbols-outlined text-[16px] text-outline">expand_more</span>
        </button>
        {{-- Deferred until opened (x-if) so the duplicated country/city lists are not in
             the initial HTML/DOM of every page — only the trigger button is. --}}
        <template x-if="open">
            <div x-transition
                 class="absolute {{ $dropAlign }} z-50 mt-2 max-h-96 w-64 max-w-[calc(100vw-1.5rem)] overflow-y-auto rounded-xl bg-surface-container-lowest p-2 shadow-ambient-lg ring-1 ring-surface-variant/60">
                <p class="px-3 pb-1 pt-2 text-label-sm font-label-sm font-bold text-outline">{{ __('auth.fields.country') }}</p>
                @foreach ($ctxCountries as $c)
                    <a href="{{ route('country.switch', $c->code) }}"
                       class="flex items-center justify-between rounded-lg px-3 py-2 text-body-md font-body-md hover:bg-surface-container-low {{ $c->id === $ctxCountry->id ? 'font-bold text-primary-container' : 'text-on-surface' }}">
                        <span>{{ $c->flag }} {{ $c->name }}</span>
                        @if ($c->id === $ctxCountry->id)<span class="material-symbols-outlined text-[18px] text-on-tertiary-container">check</span>@endif
                    </a>
                @endforeach
                @if ($ctxCities->isNotEmpty())
                    <p class="px-3 pb-1 pt-3 text-label-sm font-label-sm font-bold text-outline">{{ __('auth.fields.city') }}</p>
                    <a href="{{ route('city.switch') }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-body-md font-body-md hover:bg-surface-container-low {{ ! $ctxCityId ? 'font-bold text-primary-container' : 'text-on-surface' }}">
                        <span>{{ __('layout.header.all_events') }}</span>
                        @unless ($ctxCityId)<span class="material-symbols-outlined text-[18px] text-on-tertiary-container">check</span>@endunless
                    </a>
                    @foreach ($ctxCities as $city)
                        <a href="{{ route('city.switch', $city->id) }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-body-md font-body-md hover:bg-surface-container-low {{ $city->id === $ctxCityId ? 'font-bold text-primary-container' : 'text-on-surface' }}">
                            <span>{{ $city->name }}</span>
                            @if ($city->id === $ctxCityId)<span class="material-symbols-outlined text-[18px] text-on-tertiary-container">check</span>@endif
                        </a>
                    @endforeach
                @endif
            </div>
        </template>
    </div>
@endif
