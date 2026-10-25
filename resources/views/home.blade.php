<x-layouts.app :title="__('layout.brand')">
    <section class="rounded-card bg-white p-8 shadow-ambient">
        <h1 class="text-3xl font-bold text-indigo-brand">{{ __('layout.brand') }}</h1>
        <p class="mt-2 text-indigo-brand-700">
            {{ app()->getLocale() === 'ar'
                ? 'سوق إعادة بيع التذاكر الموثوق في الخليج'
                : 'The trusted Gulf ticket-resale marketplace' }}
        </p>

        <span class="mt-6 inline-flex items-center gap-2 rounded-element bg-emerald-brand px-4 py-2 font-semibold text-white">
            ✓ {{ __('layout.guarantee_badge') }}
        </span>
    </section>
</x-layouts.app>
