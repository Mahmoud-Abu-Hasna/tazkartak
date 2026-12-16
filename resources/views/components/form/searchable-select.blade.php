{{--
    Searchable select (Alpine). Same shape as <x-form.select>.

    Bind with wire:model="prop". Options: [['value' => 1, 'label' => 'X', 'parent' => 3], ...]
    Navigate mode: :navigate="true" :selected="$url" -> no wire:model; picking an option SPA-navigates to option.value
             (Livewire.navigate when available, else location.href). Used by the home discovery dock.
    Search box: :searchable="null" (auto: shown when > 6 options) | true | false.
    Variant: variant="dock" renders a borderless, transparent control for use inside a labelled cell
             (the caller supplies the cell, icon and caption; chevron sits at the logical end, never over the text).
    A11y: id / aria-describedby / aria-required pass through to the trigger button. The button's accessible
          name is composed as "<field label> <selected value>": pass aria-labelledby="<label id>" (preferred) or a
          string aria-label (rendered as an sr-only span); the component appends its own selected-value span id.
    Cascade: :parent-model="'country_id'" filters options by option.parent == $wire[country_id];
             :clears="['city_id']" nulls those Livewire props when the user picks a value.
--}}
@props([
    'options' => [],
    'placeholder' => '—',
    'icon' => null,
    'height' => 'h-11',
    'error' => false,
    'parentModel' => null,
    'clears' => [],
    'disabledHint' => null,
    'navigate' => false,
    'selected' => null,
    'searchable' => null,
    'variant' => 'default',
    'disabled' => false,
    'wrapperClass' => '',
])

@php
    $model = $navigate ? null : $attributes->wire('model')->value();
    $showSearch = $searchable === null ? count($options) > 6 : (bool) $searchable;
    $dock = $variant === 'dock';
    $live = $navigate ? false : $attributes->wire('model')->hasModifier('live');
    $ownLabelledby = trim((string) $attributes->get('aria-labelledby'));
    $ariaLabel = trim((string) $attributes->get('aria-label'));
    $uid = 'ss-'.substr(md5($model.'|'.$attributes->get('id').'|'.$ownLabelledby.'|'.$ariaLabel.'|'.$placeholder), 0, 8);
    $valueId = $uid.'-val';
    $labelId = $uid.'-lbl';
    // Accessible name = field label + live selected value (a bare aria-label/labelledby would hide the value).
    $labelledby = trim(($ownLabelledby !== '' ? $ownLabelledby : ($ariaLabel !== '' ? $labelId : '')).' '.$valueId);
@endphp

<div
    x-data="{
        model: @js($model),
        live: @js($live),
        navigate: @js((bool) $navigate),
        hasSearch: @js($showSearch),
        parentModel: @js($parentModel),
        clears: @js($clears),
        all: @js(array_values($options)),
        value: null,
        parent: null,
        open: false,
        q: '',
        active: 0,
        init() {
            if (this.navigate) {
                this.value = @js($selected);
                return;
            }
            this.value = this.$wire.$get(this.model) ?? null;
            if (this.parentModel) this.parent = this.$wire.$get(this.parentModel) ?? null;
            this.$wire.$watch(this.model, v => this.value = v ?? null);
            if (this.parentModel) this.$wire.$watch(this.parentModel, v => this.parent = v ?? null);
        },
        get scoped() {
            if (!this.parentModel) return this.all;
            if (this.parent === null || this.parent === '') return [];
            return this.all.filter(o => String(o.parent) === String(this.parent));
        },
        get filtered() {
            const s = this.q.trim().toLowerCase();
            return s ? this.scoped.filter(o => String(o.label).toLowerCase().includes(s)) : this.scoped;
        },
        get selectedLabel() {
            const o = this.all.find(o => String(o.value) === String(this.value ?? ''));
            return o ? o.label : '';
        },
        get locked() { return this.parentModel && (this.parent === null || this.parent === ''); },
        toggle() {
            if (this.locked) return;
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true; this.q = '';
            const i = this.filtered.findIndex(o => String(o.value) === String(this.value));
            this.active = i < 0 ? 0 : i;
            this.$nextTick(() => (this.hasSearch ? this.$refs.search : this.$refs.list).focus());
        },
        close() { this.open = false; },
        pick(o) {
            if (this.navigate) {
                this.value = o.value;
                this.close();
                window.Livewire?.navigate ? window.Livewire.navigate(o.value) : (window.location.href = o.value);
                return;
            }
            this.$wire.$set(this.model, o.value, this.live);
            this.clears.forEach(p => this.$wire.$set(p, null));
            this.value = o.value;
            this.close();
            this.$refs.btn.focus();
        },
        move(d) {
            const n = this.filtered.length;
            if (!n) return;
            this.active = (this.active + d + n) % n;
            this.$nextTick(() => this.$refs.list.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' }));
        },
    }"
    x-on:keydown.escape.stop="open && (close(), $refs.btn.focus())"
    x-on:click.outside="close()"
    {{-- dock: stay static so the chevron/panel center on the caller's relative cell (caption+value), aligning the chevron with the leading icon --}}
    class="{{ $dock ? '' : 'relative' }} {{ $wrapperClass }}"
>
    @if ($icon)
        <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 z-10 -translate-y-1/2 text-[20px] text-outline" style="direction:inherit" aria-hidden="true">{{ $icon }}</span>
    @endif

    @if ($ariaLabel !== '' && $ownLabelledby === '')
    <span id="{{ $labelId }}" class="sr-only">{{ $ariaLabel }}</span>
    @endif

    <button
        type="button"
        x-ref="btn"
        {{ $attributes->only(['id', 'aria-describedby', 'aria-required']) }}
        aria-labelledby="{{ $labelledby }}"
        x-on:click="toggle()"
        x-on:keydown.arrow-down.prevent="open ? move(1) : toggle()"
        x-on:keydown.arrow-up.prevent="open ? move(-1) : toggle()"
        :disabled="locked || @js((bool) $disabled)"
        :aria-expanded="open"
        aria-haspopup="listbox"
        @if ($dock)
        class="flex min-h-6 w-full cursor-pointer items-center rounded-md bg-transparent pe-7 ps-0 text-start text-body-md font-title-md font-semibold text-on-surface transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container disabled:cursor-not-allowed disabled:opacity-60"
        @else
        class="{{ $height }} flex w-full items-center rounded-xl bg-surface-container-low text-start text-body-md font-body-md text-on-surface transition-all focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 pe-10 {{ $icon ? 'ps-11' : 'ps-4' }} {{ $error ? 'ring-2 ring-error' : '' }}"
        @endif
    >
        <span id="{{ $valueId }}" class="truncate" :class="selectedLabel ? '' : 'text-outline'" x-text="selectedLabel || @js($placeholder)"></span>
    </button>
    <span class="material-symbols-outlined pointer-events-none absolute {{ $dock ? 'end-0' : 'end-3.5' }} top-1/2 -translate-y-1/2 text-[20px] text-outline transition-transform" style="direction:inherit" :class="open && 'rotate-180'" aria-hidden="true">expand_more</span>

    <div
        x-show="open" x-cloak x-transition.opacity.duration.100ms
        class="absolute {{ $dock ? '-inset-x-3.5 mt-3' : 'inset-x-0 mt-1' }} top-full z-30 overflow-hidden rounded-xl border border-surface-variant bg-surface-container-lowest shadow-ambient"
    >
        @if ($showSearch)
        <div class="relative border-b border-surface-variant/60 p-2">
            <span class="material-symbols-outlined pointer-events-none absolute start-5 top-1/2 -translate-y-1/2 text-[18px] text-outline" style="direction:inherit" aria-hidden="true">search</span>
            <input
                type="text" x-ref="search" x-model="q"
                x-on:input="active = 0"
                x-on:keydown.arrow-down.prevent="move(1)"
                x-on:keydown.arrow-up.prevent="move(-1)"
                x-on:keydown.enter.prevent="filtered[active] && pick(filtered[active])"
                placeholder="{{ __('components.searchable_select.search') }}"
                autocomplete="off"
                class="h-9 w-full rounded-lg bg-surface-container-low pe-3 ps-9 text-body-md font-body-md text-on-surface focus:ring-2 focus:ring-primary-container focus:outline-none"
            >
        </div>
        @endif
        <ul
            x-ref="list" role="listbox" tabindex="-1"
            x-on:keydown.arrow-down.prevent="move(1)"
            x-on:keydown.arrow-up.prevent="move(-1)"
            x-on:keydown.enter.prevent="!hasSearch && filtered[active] && pick(filtered[active])"
            x-on:keydown.space.prevent="!hasSearch && filtered[active] && pick(filtered[active])"
            x-on:keydown.tab="close()"
            class="max-h-56 overflow-y-auto p-1 focus:outline-none"
        >
            <template x-for="(o, i) in filtered" :key="o.value">
                <li
                    role="option"
                    :aria-selected="String(o.value) === String(value ?? '')"
                    :data-active="i === active"
                    x-on:click="pick(o)"
                    x-on:mouseenter="active = i"
                    class="flex cursor-pointer items-center justify-between gap-2 rounded-lg px-3 py-2 text-body-md font-body-md text-on-surface"
                    :class="i === active ? 'bg-surface-container' : ''"
                >
                    <span class="truncate" x-text="o.label"></span>
                    <span x-show="String(o.value) === String(value ?? '')" class="material-symbols-outlined text-[18px] text-primary-container" aria-hidden="true">check</span>
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-3 py-3 text-center text-label-md font-label-md text-on-surface-variant">{{ __('components.searchable_select.no_results') }}</li>
        </ul>
    </div>
</div>
