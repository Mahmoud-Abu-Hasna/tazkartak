@php($locale = app()->getLocale())
<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
    {{-- Header + tabs --}}
    <section class="flex flex-col gap-space-md">
        <div class="flex flex-col gap-space-sm">
            <h1 class="text-headline-lg font-headline-lg font-bold tracking-tight text-primary">{{ __('pages.contact.title') }}</h1>
            <p class="max-w-2xl text-body-lg font-body-lg leading-relaxed text-on-surface-variant">{{ __('pages.contact.subtitle') }}</p>
        </div>
        <x-page-tabs current="contact" />
    </section>

    <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-12">
        {{-- Form --}}
        <div class="lg:col-span-7">
            <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="mb-space-md flex flex-col gap-0.5">
                    <h2 class="text-headline-sm font-headline-sm font-bold text-primary">{{ __('pages.contact.form_title') }}</h2>
                    <p class="text-body-md font-body-md text-on-surface-variant">{{ __('pages.contact.form_desc') }}</p>
                </div>

                @if (session('contact_ref'))
                    <div class="mb-space-md flex items-start gap-space-sm rounded-xl bg-tertiary-fixed p-space-md text-on-tertiary-fixed" role="status">
                        <span class="material-symbols-outlined text-[24px] text-on-tertiary-container">task_alt</span>
                        <div class="flex flex-col">
                            <span class="font-bold">{{ __('pages.contact.success', ['ref' => session('contact_ref')]) }}</span>
                            <span class="text-body-md">{{ session('contact_priority') }}</span>
                        </div>
                    </div>
                @endif

                <form wire:submit="submit" class="flex flex-col gap-space-md">
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="c-name">{{ __('pages.contact.name') }}</label>
                        <input wire:model="name" id="c-name" type="text" class="h-12 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('name') ring-2 ring-error @enderror">
                        @error('name') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                        <div class="flex flex-col gap-space-xs">
                            <label class="text-label-md font-label-md font-semibold text-on-surface" for="c-phone">{{ __('pages.contact.phone') }}</label>
                            <input wire:model="phone" id="c-phone" type="tel" dir="ltr" class="h-12 rounded-xl bg-surface-container-low px-3 text-left text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                        </div>
                        <div class="flex flex-col gap-space-xs">
                            <label class="text-label-md font-label-md font-semibold text-on-surface" for="c-email">{{ __('pages.contact.email') }}</label>
                            <input wire:model="email" id="c-email" type="email" dir="ltr" class="h-12 rounded-xl bg-surface-container-low px-3 text-left text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('email') ring-2 ring-error @enderror">
                            @error('email') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="c-subject">{{ __('pages.contact.subject') }}</label>
                        <select wire:model="subject" id="c-subject" class="h-12 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('subject') ring-2 ring-error @enderror">
                            <option value="">{{ __('pages.contact.subject_ph') }}</option>
                            @foreach ($subjects as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('subject') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="c-message">{{ __('pages.contact.message') }}</label>
                        <textarea wire:model="message" id="c-message" rows="5" placeholder="{{ __('pages.contact.message_ph') }}" class="rounded-xl bg-surface-container-low p-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('message') ring-2 ring-error @enderror"></textarea>
                        @error('message') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                            class="flex h-14 items-center justify-center gap-space-sm rounded-xl bg-secondary-container text-title-md font-title-md font-bold text-on-secondary shadow-md transition-all hover:bg-secondary active:scale-[0.99] disabled:opacity-60">
                        <span class="material-symbols-outlined text-[20px]">send</span>
                        <span wire:loading.remove wire:target="submit">{{ __('pages.contact.send') }}</span>
                        <span wire:loading wire:target="submit">…</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Channels --}}
        <div class="flex flex-col gap-space-md lg:col-span-5">
            <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-md shadow-sm">
                <div class="mb-space-sm flex items-center gap-space-sm">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-tertiary-fixed text-on-tertiary-fixed"><span class="material-symbols-outlined text-[26px]">chat_bubble</span></div>
                    <div>
                        <h3 class="text-title-md font-title-md font-bold text-primary">{{ __('pages.contact.channels_whatsapp') }}</h3>
                        <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('pages.contact.channels_whatsapp_desc') }}</p>
                    </div>
                </div>
                <a href="#" class="flex h-11 items-center justify-center gap-2 rounded-xl bg-tertiary-fixed text-[14px] font-bold text-on-tertiary-fixed transition-colors hover:bg-tertiary-fixed-dim">
                    <span class="material-symbols-outlined text-[18px]">send</span>{{ __('pages.contact.open_whatsapp') }}
                </a>
            </div>

            <div class="rounded-2xl bg-primary-container p-space-md text-on-primary shadow-md">
                <div class="mb-space-sm flex items-center gap-space-sm">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-on-primary/10 text-primary-fixed"><span class="material-symbols-outlined text-[26px]">phone_in_talk</span></div>
                    <div>
                        <h3 class="text-title-md font-title-md font-bold">{{ __('pages.contact.channels_phone') }}</h3>
                        <p class="text-label-sm font-label-sm text-primary-fixed-dim">{{ __('pages.contact.channels_phone_desc') }}</p>
                    </div>
                </div>
                <div class="mb-space-sm rounded-xl bg-on-primary/5 p-3 text-center text-headline-sm font-headline-sm font-bold tracking-widest text-primary-fixed" dir="ltr">{{ __('layout.footer.support_phone') }}</div>
                <a href="tel:{{ preg_replace('/\s+/', '', __('layout.footer.support_phone')) }}" class="flex h-11 items-center justify-center gap-2 rounded-xl bg-primary-fixed text-[14px] font-bold text-on-primary-fixed transition-colors hover:bg-surface">
                    <span class="material-symbols-outlined text-[18px]">call</span>{{ __('pages.contact.call_now') }}
                </a>
            </div>

            <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-md shadow-sm">
                <div class="mb-space-sm flex items-center gap-space-sm">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-surface-container-high text-primary"><span class="material-symbols-outlined text-[22px]">alternate_email</span></div>
                    <div>
                        <h3 class="text-[16px] font-bold text-primary">{{ __('pages.contact.channels_email') }}</h3>
                        <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('pages.contact.channels_email_desc') }}</p>
                    </div>
                </div>
                <a href="mailto:{{ __('layout.footer.support_email') }}" class="flex h-11 items-center justify-center gap-2 rounded-xl bg-surface-container text-[13px] font-bold text-primary transition-colors hover:bg-surface-container-high" dir="ltr">
                    <span class="material-symbols-outlined text-[18px]">mail</span>{{ __('layout.footer.support_email') }}
                </a>
            </div>
        </div>
    </div>
</div>
