<?php

use App\Http\Middleware\SetLocale;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyEmail;
use App\Livewire\Category;
use App\Livewire\Checkout;
use App\Livewire\Dashboard\Index as Dashboard;
use App\Livewire\Event\Show as EventShow;
use App\Livewire\Home;
use App\Livewire\Search;
use App\Livewire\Sell\Wizard as SellWizard;
use App\Models\Coupon;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CountryContext;
use App\Services\Escrow\EscrowService;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ── Browsing ─────────────────────────────────────────────────────────────────
Route::get('/', Home::class)->name('home');
Route::get('/category/{slug}', Category::class)->name('category');
Route::get('/events/{slug}', EventShow::class)->name('events.show');
Route::get('/search', Search::class)->name('search');

// Trust & static pages.
Route::get('/about', \App\Livewire\Pages\About::class)->name('about');
Route::get('/faq', \App\Livewire\Pages\Faq::class)->name('faq');
Route::get('/contact', \App\Livewire\Pages\Contact::class)->name('contact');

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

    // ── Checkout & escrow ────────────────────────────────────────────────────
    Route::get('/checkout/{listing}', Checkout::class)->name('checkout.show');

    // Gateway return — payment is verified SERVER-SIDE and the amount reconciled
    // against the order's own total before any funds are placed in escrow.
    Route::get('/checkout/{order}/callback', function (Order $order, PaymentGateway $gateway, EscrowService $escrow) {
        abort_unless($order->buyer_id === Auth::id(), 403);

        $driver = (string) config('services.payments.driver');

        if ($order->status !== Order::STATUS_PENDING) {
            // Already settled (e.g. an admin confirmed a manual payment) — but if the gateway
            // nonetheless captured funds, record a pending refund instead of dropping the double charge.
            $late = $gateway->verify($order, request()->query());
            if ($late->success && $late->amountMinor === $order->total_minor && $late->currency === $order->currency) {
                $escrow->refundDuplicateCapture($order, $late, $driver);
            }

            return redirect()->route('dashboard', ['tab' => 'orders']); // idempotent
        }

        $result = $gateway->verify($order, request()->query());

        $reconciled = $result->success
            && $result->amountMinor === $order->total_minor
            && $result->currency === $order->currency;

        // Replay guard: a gateway reference already settled on a different order.
        $replay = $reconciled && Payment::where('gateway_reference', $result->reference)
            ->where('status', Payment::STATUS_PAID)
            ->where('order_id', '!=', $order->id)
            ->exists();

        if (! $reconciled || $replay) {
            // Audit the rejected attempt — no money moves.
            $order->payments()->create([
                'gateway' => $driver,
                'gateway_reference' => $result->reference,
                'amount_minor' => $result->amountMinor,
                'currency' => $result->currency,
                'status' => Payment::STATUS_FAILED,
                'raw_response' => $result->raw,
            ]);
            Log::warning('Checkout callback rejected', [
                'order_id' => $order->id, 'reference' => $result->reference,
                'reconciled' => $reconciled, 'replay' => $replay,
            ]);

            return redirect()->route('dashboard', ['tab' => 'orders'])->with('checkout_error', __('checkout.failed'));
        }

        try {
            $escrow->holdOnPayment($order, $result, $driver);
        } catch (\Throwable $e) {
            // Buyer was charged but the listing can no longer be fulfilled → refund.
            Log::warning('Checkout settlement failed; refunding', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            $escrow->refundUnfulfilled($order, $result, $driver);

            return redirect()->route('dashboard', ['tab' => 'orders'])->with('checkout_error', __('checkout.unfulfilled'));
        }

        // Count the coupon redemption only once the payment is confirmed and held.
        if ($order->coupon_code) {
            try {
                Coupon::where('code', $order->coupon_code)->increment('redeemed_count');
            } catch (\Throwable $e) {
                Log::warning('Coupon redemption count failed', ['order_id' => $order->id, 'coupon' => $order->coupon_code]);
            }
        }

        return redirect()->route('dashboard', ['tab' => 'orders'])->with('status', __('checkout.paid'));
    })->name('checkout.callback');

    // Ownership-gated ticket PDF (private disk; never a public URL).
    Route::get('/tickets/{listing}/download', function (Listing $listing) {
        $userId = Auth::id();

        if (Auth::user()?->isAdmin()) {
            abort_unless($listing->pdf_path && Storage::disk('tickets')->exists($listing->pdf_path), 404);

            return Storage::disk('tickets')->download($listing->pdf_path, "ticket-{$listing->id}.pdf");
        }

        $isSeller = (int) $listing->seller_id === (int) $userId;
        $isBuyer = $listing->orderItems()
            ->whereHas('order', fn ($q) => $q->where('buyer_id', $userId)
                ->whereIn('status', [Order::STATUS_PAID, Order::STATUS_ATTENDED, Order::STATUS_RELEASED]))
            ->exists();

        abort_unless($isSeller || $isBuyer, 403);
        abort_unless($listing->pdf_path && Storage::disk('tickets')->exists($listing->pdf_path), 404);

        return Storage::disk('tickets')->download($listing->pdf_path, "ticket-{$listing->id}.pdf");
    })->name('tickets.download');

    // Ownership-gated manual-payment proof image (private disk; admin or the owning buyer only).
    Route::get('/payments/{payment}/proof', function (Payment $payment) {
        $isOwner = (int) $payment->order()->value('buyer_id') === (int) Auth::id();

        abort_unless(Auth::user()?->isAdmin() || $isOwner, 403);
        abort_unless($payment->proof_path && Storage::disk('payment_proofs')->exists($payment->proof_path), 404);

        return Storage::disk('payment_proofs')->response($payment->proof_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    })->name('payments.proof');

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

// ── Admin panel (staff only) ─────────────────────────────────────────────────
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', \App\Livewire\Admin\Dashboard::class)->name('dashboard');
    Route::get('/reports', \App\Livewire\Admin\Reports::class)->name('reports');
    Route::get('/listings', \App\Livewire\Admin\Listings::class)->name('listings');
    Route::get('/orders', \App\Livewire\Admin\Orders::class)->name('orders');
    Route::get('/disputes', \App\Livewire\Admin\Disputes::class)->name('disputes');
    Route::get('/refunds', \App\Livewire\Admin\Refunds::class)->name('refunds');
    Route::get('/events', \App\Livewire\Admin\Events::class)->name('events');
    Route::get('/categories', \App\Livewire\Admin\Categories::class)->name('categories');
    Route::get('/payment-methods', \App\Livewire\Admin\PaymentMethods::class)->name('payment-methods');
    Route::get('/manual-payments', \App\Livewire\Admin\ManualPayments::class)->name('manual-payments');
    Route::get('/geography', \App\Livewire\Admin\Geography::class)->name('geography');
    Route::get('/geography/{country}/cities', \App\Livewire\Admin\GeographyCities::class)->name('geography.cities');
    Route::get('/places', \App\Livewire\Admin\Places::class)->name('places');
    Route::get('/coupons', \App\Livewire\Admin\Coupons::class)->name('coupons');
    Route::get('/contact-messages', \App\Livewire\Admin\ContactMessages::class)->name('contact-messages');
    Route::get('/users', \App\Livewire\Admin\Users::class)->name('users');
    Route::get('/roles', \App\Livewire\Admin\Roles::class)->name('roles');
});
