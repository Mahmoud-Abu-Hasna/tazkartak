<?php

use App\Http\Middleware\SetLocale;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyEmail;
use App\Livewire\Category;
use App\Livewire\Dashboard\Index as Dashboard;
use App\Livewire\Event\Show as EventShow;
use App\Livewire\Home;
use App\Livewire\Search;
use App\Livewire\Sell\Wizard as SellWizard;
use App\Services\CountryContext;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ── Browsing ─────────────────────────────────────────────────────────────────
Route::get('/', Home::class)->name('home');
Route::get('/category/{slug}', Category::class)->name('category');
Route::get('/events/{slug}', EventShow::class)->name('events.show');
Route::get('/search', Search::class)->name('search');

// Country / city switch — drives CountryContext (currency, VAT, payments, visible events).
Route::get('/country/{code}', function (string $code, CountryContext $context) {
    $context->setCountry($code);

    return back();
})->name('country.switch');

Route::get('/city/{city?}', function (?string $city, CountryContext $context) {
    $context->setCity($city);

    return back();
})->name('city.switch');

// Switch the UI language (ar/en). Persists to session and, if logged in, the user profile.
Route::get('/locale/{locale}', function (string $locale, Request $request) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);

    $request->session()->put('locale', $locale);

    if ($user = Auth::user()) {
        $user->forceFill(['locale' => $locale])->save();
    }

    return back();
})->name('locale.switch');

// ── Auth (guests only) ───────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

// ── Authenticated ────────────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/sell', SellWizard::class)->name('sell');

    // Plain email verification (notice → signed link → verified).
    Route::get('/verify-email', VerifyEmail::class)->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->intended(route('dashboard').'?verified=1');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', __('auth.verify.resent'));
    })->middleware('throttle:6,1')->name('verification.send');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    })->name('logout');
});
