<?php

namespace App\Providers;

use App\Models\Country;
use App\Models\EventCategory;
use App\Services\CountryContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One resolved country per request; shared across the app.
        $this->app->singleton(CountryContext::class);

        // Payment gateway driver. Fails closed: the no-payment `fake` driver is only
        // ever allowed in local/testing, and an unknown driver is an error (so a
        // missing/mistyped PAYMENTS_DRIVER in production can never settle for free).
        $this->app->bind(\App\Services\Payments\PaymentGateway::class, function ($app) {
            return match (config('services.payments.driver')) {
                'myfatoorah' => new \App\Services\Payments\MyFatoorahGateway,
                'fake' => $app->environment('local', 'testing')
                    ? new \App\Services\Payments\FakeGateway
                    : throw new \RuntimeException('The fake payment gateway is not allowed in '.$app->environment().'.'),
                default => throw new \RuntimeException('Unknown payments driver: '.config('services.payments.driver')),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Super-admin bypass: super_admin passes every permission check; null lets normal checks run.
        Gate::before(fn ($user, $ability) => $user->hasRole('super_admin') ? true : null);

        // Re-apply the admin gate on every Livewire update request, so a demoted admin's live
        // component snapshot cannot keep acting (the route middleware only runs on page load).
        \Livewire\Livewire::addPersistentMiddleware([\App\Http\Middleware\EnsureUserIsAdmin::class]);

        // Feed the unified header/footer their country-driven, bilingual data.
        View::composer(['components.header', 'components.footer', 'components.bottom-nav', 'components.region-select'], function ($view) {
            $context = app(CountryContext::class);
            $country = $context->current();

            $view->with([
                'ctxCountry' => $country,
                'ctxCountries' => Country::where('is_active', true)->orderBy('sort_order')->get(),
                'ctxCityId' => $context->cityId(),
                'ctxCurrency' => $context->currencyCode(),
                'ctxCities' => $country
                    ? $country->cities()->where('is_active', true)->orderBy('sort_order')->get()
                    : collect(),
                // Top-level only: the header/footer nav lists families, not subcategories
                // (subcategories are reached by drilling into a category page).
                'ctxCategories' => EventCategory::whereNull('parent_id')->where('is_active', true)->orderBy('sort_order')->get(),
                'ctxPaymentMethods' => $context->paymentMethods(),
            ]);
        });
    }
}
