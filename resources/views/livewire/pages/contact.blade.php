@php($locale = app()->getLocale())
<div dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" class="flex w-full flex-col gap-space-lg">
    {{-- Header band: breadcrumb, live badge, title, response-time, tabs --}}
    <section class="rounded-3xl bg-surface-container-low p-space-lg md:p-space-xl">
        <nav aria-label="{{ __('pages.contact.title') }}" class="mb-space-md flex items-center gap-space-xs text-label-md font-label-md text-on-surface-variant">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-1 transition-colors hover:text-primary">
                <span class="material-symbols-outlined text-[16px]">home</span>
                <span>{{ __('pages.contact.breadcrumb_home') }}</span>
            </a>
            <span class="material-symbols-outlined text-[14px] text-outline rtl:rotate-180">chevron_right</span>
            <span class="font-bold text-primary">{{ __('pages.contact.title') }}</span>
        </nav>

        <div class="flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div class="flex max-w-3xl flex-col gap-space-xs">
                <span class="inline-flex w-fit items-center gap-2 rounded-full bg-tertiary-fixed px-3 py-1 text-label-sm font-label-sm font-bold tracking-wide text-on-tertiary-fixed">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-on-tertiary-container"></span>
                    <span>{{ __('pages.contact.live_badge') }}</span>
                </span>
                <h1 class="text-headline-lg font-headline-lg font-bold tracking-tight text-primary">{{ __('pages.contact.title') }}</h1>
                <p class="text-body-lg font-body-lg leading-relaxed text-on-surface-variant">{{ __('pages.contact.subtitle') }}</p>
            </div>

            <div class="flex shrink-0 items-center gap-space-sm self-start rounded-2xl bg-surface-container-lowest px-space-md py-space-sm shadow-sm md:self-auto">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-secondary-fixed text-on-secondary-fixed">
                    <span class="material-symbols-outlined text-[22px]">timer</span>
                </div>
                <div>
                    <span class="block text-label-sm font-label-sm text-outline">{{ __('pages.contact.response_label') }}</span>
                    <span class="text-title-md font-title-md font-bold text-primary">{{ __('pages.contact.response_value') }}</span>
                </div>
            </div>
        </div>

        <div class="mt-space-lg">
            <x-page-tabs current="contact" />
        </div>
    </section>

    {{-- Body: form + channels --}}
    <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
        {{-- Form --}}
        <div class="relative overflow-hidden rounded-3xl bg-surface-container-lowest p-space-lg shadow-sm lg:col-span-7 md:p-space-xl">
            <div class="pointer-events-none absolute -top-12 -start-12 h-48 w-48 rounded-full bg-secondary-fixed/20 blur-2xl"></div>

            <div class="relative flex items-center justify-between gap-space-sm pb-space-md">
                <div class="flex flex-col gap-0.5">
                    <h2 class="text-headline-sm font-headline-sm font-bold text-primary">{{ __('pages.contact.form_title') }}</h2>
                    <p class="text-body-md font-body-md text-on-surface-variant">{{ __('pages.contact.form_desc') }}</p>
                </div>
                <div class="hidden shrink-0 items-center gap-1.5 rounded-full bg-surface-container px-3 py-1.5 text-label-md font-label-md font-bold text-on-primary-container sm:flex">
                    <span class="material-symbols-outlined text-[16px] text-secondary-container">bolt</span>
                    <span>{{ __('pages.contact.fast_badge') }}</span>
                </div>
            </div>

            @if (session('contact_ref'))
                <div class="relative mb-space-md flex items-start gap-space-sm rounded-xl bg-tertiary-fixed p-space-md text-on-tertiary-fixed" role="status">
                    <span class="material-symbols-outlined text-[24px] text-on-tertiary-container">task_alt</span>
                    <div class="flex flex-col">
                        <span class="font-bold">{{ __('pages.contact.success', ['ref' => session('contact_ref')]) }}</span>
                        <span class="text-body-md font-body-md">{{ session('contact_priority') }}</span>
                    </div>
                </div>
            @endif

            <form wire:submit="submit" class="relative flex flex-col gap-space-md">
                {{-- Full name --}}
                <div class="flex flex-col gap-1.5">
                    <label class="text-[14px] font-semibold text-on-surface" for="c-name">
                        {{ __('pages.contact.name') }} <span class="text-secondary-container">*</span>
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-3.5 text-[20px] text-outline">badge</span>
                        <input wire:model="name" id="c-name" type="text" placeholder="{{ __('pages.contact.name_ph') }}"
                               class="h-12 w-full rounded-xl bg-surface px-4 ps-11 text-body-md font-body-md text-on-surface shadow-sm transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container/20 focus:outline-none @error('name') ring-2 ring-error @enderror">
                    </div>
                    @error('name')
                        <p class="text-label-sm font-label-sm text-error">{{ $message }}</p>
                    @else
                        <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('pages.contact.name_hint') }}</p>
                    @enderror
                </div>

                {{-- Phone + email --}}
                <div class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-[14px] font-semibold text-on-surface" for="c-phone">{{ __('pages.contact.phone') }}</label>
                        <div class="flex h-12 items-center gap-2 rounded-xl bg-surface px-3 shadow-sm transition-all focus-within:bg-surface-container-lowest focus-within:ring-2 focus-within:ring-primary-container/20">
                            <span class="material-symbols-outlined shrink-0 text-[20px] text-outline">smartphone</span>
                            <input wire:model="phone" id="c-phone" type="tel" dir="ltr" placeholder="{{ __('pages.contact.phone_ph') }}"
                                   class="h-full w-full bg-transparent text-start text-body-md font-body-md text-on-surface placeholder:text-outline focus:outline-none">
                            @if ($country?->dial_code)
                                <span class="flex shrink-0 items-center gap-1 rounded-lg bg-surface-container-high/60 px-2 py-1" dir="ltr">
                                    <span class="text-[13px] font-bold text-primary">{{ $country->dial_code }}</span>
                                    <span class="text-[14px] leading-none">{{ $country->flag }}</span>
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label class="text-[14px] font-semibold text-on-surface" for="c-email">
                            {{ __('pages.contact.email') }} <span class="text-secondary-container">*</span>
                        </label>
                        <div class="relative">
                            <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-3.5 text-[20px] text-outline">mail</span>
                            <input wire:model="email" id="c-email" type="email" dir="ltr" placeholder="{{ __('pages.contact.email_ph') }}"
                                   class="h-12 w-full rounded-xl bg-surface px-4 ps-11 text-start text-body-md font-body-md text-on-surface shadow-sm transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container/20 focus:outline-none @error('email') ring-2 ring-error @enderror">
                        </div>
                        @error('email') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Subject --}}
                <div class="flex flex-col gap-1.5">
                    <label class="text-[14px] font-semibold text-on-surface" for="c-subject">
                        {{ __('pages.contact.subject') }} <span class="text-secondary-container">*</span>
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-3.5 text-[20px] text-outline">category</span>
                        <select wire:model="subject" id="c-subject"
                                class="h-12 w-full appearance-none rounded-xl bg-surface px-4 ps-11 pe-10 text-body-md font-body-md text-on-surface shadow-sm transition-all focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container/20 focus:outline-none @error('subject') ring-2 ring-error @enderror">
                            <option value="">{{ __('pages.contact.subject_ph') }}</option>
                            @foreach ($subjects as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined pointer-events-none absolute end-3.5 top-3.5 text-[20px] text-outline">expand_more</span>
                    </div>
                    @error('subject') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>

                {{-- Message --}}
                <div class="flex flex-col gap-1.5">
                    <label class="text-[14px] font-semibold text-on-surface" for="c-message">
                        {{ __('pages.contact.message') }} <span class="text-secondary-container">*</span>
                    </label>
                    <textarea wire:model="message" id="c-message" rows="5" placeholder="{{ __('pages.contact.message_ph') }}"
                              class="resize-none rounded-xl bg-surface p-4 text-body-md font-body-md text-on-surface shadow-sm transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container/20 focus:outline-none @error('message') ring-2 ring-error @enderror"></textarea>
                    @error('message') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>

                {{-- Submit --}}
                <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                        class="flex h-14 w-full items-center justify-center gap-space-sm rounded-2xl bg-secondary-container text-[16px] font-bold text-on-primary shadow-md transition-all hover:bg-secondary hover:shadow-lg active:scale-[0.99] disabled:opacity-60">
                    <span wire:loading.remove wire:target="submit">{{ __('pages.contact.send') }}</span>
                    <span wire:loading.remove wire:target="submit" class="material-symbols-outlined text-[20px]">cloud_upload</span>
                    <span wire:loading wire:target="submit">…</span>
                </button>

                {{-- Inline trust strip --}}
                <div class="flex items-center justify-center gap-2 pt-1 text-center text-label-sm font-label-sm text-on-surface-variant">
                    <span class="material-symbols-outlined text-[16px] text-tertiary-container">verified_user</span>
                    <span>{{ __('pages.contact.trust_strip') }}</span>
                </div>
            </form>
        </div>

        {{-- Channels --}}
        <div class="flex flex-col gap-space-md lg:col-span-5">
            {{-- WhatsApp --}}
            <div class="rounded-2xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <div class="mb-space-sm flex items-start gap-3">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-tertiary-fixed text-on-tertiary-fixed">
                        <span class="material-symbols-outlined text-[26px]">chat_bubble</span>
                    </div>
                    <div>
                        <h3 class="text-headline-sm font-headline-sm font-bold text-primary">{{ __('pages.contact.channels_whatsapp') }}</h3>
                        <div class="mt-0.5 flex items-center gap-1.5">
                            <span class="h-2 w-2 animate-ping rounded-full bg-on-tertiary-container"></span>
                            <span class="text-label-sm font-label-sm font-bold text-on-tertiary-container">{{ __('pages.contact.whatsapp_status') }}</span>
                        </div>
                    </div>
                </div>
                <p class="mb-space-md text-body-md font-body-md text-on-surface-variant">{{ __('pages.contact.channels_whatsapp_desc') }}</p>
                <a href="#" class="flex h-11 items-center justify-center gap-2 rounded-xl bg-tertiary-fixed text-[14px] font-bold text-on-tertiary-fixed shadow-sm transition-colors hover:bg-tertiary-fixed-dim">
                    <span class="material-symbols-outlined text-[18px]">send</span>{{ __('pages.contact.open_whatsapp') }}
                </a>
            </div>

            {{-- Phone --}}
            <div class="rounded-2xl bg-primary-container p-space-md text-on-primary shadow-md">
                <div class="mb-space-sm flex items-start justify-between gap-space-sm">
                    <div class="flex items-center gap-3">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-on-primary/10 text-primary-fixed">
                            <span class="material-symbols-outlined text-[26px]">phone_in_talk</span>
                        </div>
                        <div>
                            <span class="block text-label-sm font-label-sm font-bold text-primary-fixed-dim">{{ __('pages.contact.phone_availability') }}</span>
                            <h3 class="text-headline-sm font-headline-sm font-bold text-on-primary">{{ __('pages.contact.channels_phone') }}</h3>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-secondary-container px-2.5 py-1 text-label-sm font-label-sm font-bold text-on-primary">{{ __('pages.contact.phone_badge_free') }}</span>
                </div>
                <div class="my-space-sm flex items-center justify-between rounded-xl bg-on-primary/5 p-3">
                    <span class="text-headline-sm font-headline-sm font-bold tracking-widest text-primary-fixed" dir="ltr">{{ __('layout.footer.support_phone') }}</span>
                    <span class="text-label-sm font-label-sm text-on-primary-container">{{ __('pages.contact.phone_networks') }}</span>
                </div>
                <a href="tel:{{ preg_replace('/\s+/', '', __('layout.footer.support_phone')) }}" class="mt-3 flex h-11 items-center justify-center gap-2 rounded-xl bg-primary-fixed text-[14px] font-bold text-on-primary-fixed shadow-sm transition-colors hover:bg-surface">
                    <span class="material-symbols-outlined text-[18px]">call</span>{{ __('pages.contact.call_now') }}
                </a>
            </div>

            {{-- Email --}}
            <div class="rounded-2xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <div class="mb-2 flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-container-high text-primary">
                        <span class="material-symbols-outlined text-[22px]">alternate_email</span>
                    </div>
                    <div>
                        <h3 class="text-[16px] font-bold text-primary">{{ __('pages.contact.channels_email') }}</h3>
                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('pages.contact.channels_email_desc') }}</span>
                    </div>
                </div>
                <div class="my-2 flex items-center justify-between rounded-lg bg-surface p-2.5">
                    <span class="text-body-md font-body-md font-bold text-primary" dir="ltr">{{ __('layout.footer.support_email') }}</span>
                    <span class="material-symbols-outlined text-[18px] text-outline">mark_email_read</span>
                </div>
                <a href="mailto:{{ __('layout.footer.support_email') }}" class="flex h-10 items-center justify-center gap-1.5 rounded-xl bg-surface-container text-[13px] font-bold text-primary transition-colors hover:bg-surface-container-high">
                    <span class="material-symbols-outlined text-[16px]">mail</span>{{ __('pages.contact.send_email') }}
                </a>
            </div>
        </div>
    </div>

    {{-- Priority trust banner --}}
    <section class="flex flex-col items-center justify-between gap-space-md rounded-2xl bg-primary-container p-space-md text-on-primary shadow-md md:flex-row md:p-space-lg">
        <div class="flex items-center gap-space-md">
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-tertiary-fixed text-on-tertiary-fixed shadow-sm">
                <span class="material-symbols-outlined text-[32px]">security</span>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-headline-sm font-headline-sm font-bold text-on-primary">{{ __('pages.contact.banner_title') }}</h3>
                    <x-guarantee-badge />
                </div>
                <p class="mt-1 max-w-3xl text-body-md font-body-md leading-relaxed text-on-primary-container">{{ __('pages.contact.banner_desc') }}</p>
            </div>
        </div>
        <a href="{{ route('about') }}" wire:navigate class="flex w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-on-primary/10 px-space-md py-3 text-[14px] font-bold text-on-primary transition-colors hover:bg-on-primary/20 md:w-auto">
            <span class="material-symbols-outlined text-[18px]">verified</span>{{ __('pages.contact.banner_cta') }}
        </a>
    </section>
</div>
