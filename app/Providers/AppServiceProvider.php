<?php

namespace App\Providers;

use App\Models\Country;
use App\Models\EventCategory;
use App\Services\CountryContext;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Feed the unified header/footer their country-driven, bilingual data.
        View::composer(['components.header', 'components.footer'], function ($view) {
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
                'ctxCategories' => EventCategory::where('is_active', true)->orderBy('sort_order')->get(),
                'ctxPaymentMethods' => $context->paymentMethods(),
            ]);
        });
    }
}
