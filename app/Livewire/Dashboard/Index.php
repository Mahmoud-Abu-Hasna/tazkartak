<?php

namespace App\Livewire\Dashboard;

use App\Models\City;
use App\Models\Country;
use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use WithPagination;

    /** Active tab — bound to the URL so tabs are shareable/back-button friendly. */
    #[Url]
    public string $tab = 'orders';

    // Profile form
    public string $name = '';
    public ?string $phone = '';
    public ?int $country_id = null;
    public ?int $city_id = null;

    // Password form
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    // Buyer "report a problem" modal state
    public ?int $reportingOrderId = null;
    public string $reportReason = '';

    // Buyer "cancel pending order" inline-confirm state
    public ?int $confirmingCancelOrderId = null;

    // Seller "withdraw listing" inline-confirm state
    public ?int $confirmingWithdrawId = null;

    protected const TABS = ['orders', 'listings', 'profile', 'rewards', 'earnings'];

    /** Tabs the current user may open (earnings is seller-only). */
    protected function allowedTabs(): array
    {
        return Auth::user()?->is_seller
            ? self::TABS
            : array_values(array_diff(self::TABS, ['earnings']));
    }

    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->phone = $user->phone;
        $this->country_id = $user->country_id;
        $this->city_id = $user->city_id;

        if (! in_array($this->tab, $this->allowedTabs(), true)) {
            $this->tab = 'orders';
        }
    }

    public function selectTab(string $tab): void
    {
        $this->tab = in_array($tab, $this->allowedTabs(), true) ? $tab : 'orders';
    }

    /** Reset the dependent city whenever the country changes. */
    public function updatedCountryId(): void
    {
        $this->city_id = null;
    }

    public function updateProfile()
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', Rule::unique('users', 'phone')->ignore($user->id)],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?: null,
            'country_id' => $validated['country_id'],
            'city_id' => $validated['city_id'],
        ]);

        session()->flash('profile_status', __('dashboard.profile.saved'));
    }

    public function updatePassword()
    {
        $validated = $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'new_password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        Auth::user()->update(['password' => $validated['new_password']]);

        $this->reset('current_password', 'new_password', 'new_password_confirmation');

        session()->flash('password_status', __('dashboard.profile.password_updated'));
    }

    /** Buyer confirms they attended → starts the seller's payout window (escrow). */
    public function confirmAttendance(int $orderId, \App\Services\Escrow\EscrowService $escrow): void
    {
        $order = Auth::user()->orders()->whereKey($orderId)->firstOrFail();

        if ($order->status === \App\Models\Order::STATUS_PAID) {
            try {
                $escrow->confirmAttendance($order);
            } catch (\DomainException) {
                session()->flash('order_error', __('dashboard.orders.attendance_too_early'));

                return;
            }

            session()->flash('order_status', __('dashboard.orders.attendance_done'));
        }
    }

    /** Buyer asks to cancel an abandoned pending order (inline confirm, owner-only). */
    public function askCancelOrder(int $orderId): void
    {
        $this->confirmingCancelOrderId = Auth::user()->orders()
            ->where('status', Order::STATUS_PENDING)->whereKey($orderId)->firstOrFail()->id;
    }

    public function keepOrder(): void
    {
        $this->confirmingCancelOrderId = null;
    }

    /** Buyer cancels their own PENDING order (no money moved — state change lives in EscrowService). */
    public function cancelPendingOrder(int $orderId, \App\Services\Escrow\EscrowService $escrow): void
    {
        $order = Auth::user()->orders()->whereKey($orderId)->firstOrFail(); // owner scope
        $this->confirmingCancelOrderId = null;

        if ($escrow->cancelPendingByBuyer($order)) {
            session()->flash('order_status', __('dashboard.orders.cancel_success'));

            return;
        }

        session()->flash('order_error', __('dashboard.orders.cancel_not_allowed'));
    }

    public function openReport(int $orderId): void
    {
        $this->resetValidation();
        $this->reportReason = '';
        $this->reportingOrderId = $orderId;
    }

    public function closeReport(): void
    {
        $this->resetValidation();
        $this->reportingOrderId = null;
        $this->reportReason = '';
    }

    /**
     * Buyer reports a problem with a paid/attended order. ONLY flags it (admin decides penalty vs
     * refund vs dismiss) — never touches escrow/money. An open report pauses scheduled auto-payout.
     */
    public function reportIssue(int $orderId, string $reason): void
    {
        $order = Auth::user()->orders()->whereKey($orderId)->firstOrFail();

        $this->reportReason = trim($reason);
        $this->validate(
            ['reportReason' => ['required', 'string', 'min:5', 'max:1000']],
            [],
            ['reportReason' => __('dashboard.orders.report_reason_label')],
        );

        $flagged = DB::transaction(function () use ($order): ?string {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [Order::STATUS_PAID, Order::STATUS_ATTENDED], true)) {
                return 'report_not_allowed';
            }
            if ($locked->hasOpenIssue()) {
                return 'report_already';
            }
            // One report per order, ever (product choice): a dismissed report is not re-fileable,
            // so it can't re-freeze payout or overwrite the note. A genuine new issue goes via support.
            if ($locked->issue_reported_at !== null) {
                return 'report_closed';
            }

            $locked->forceFill([
                'issue_reported_at' => now(),
                'issue_note' => $this->reportReason,
                'issue_resolved_at' => null,
            ])->save();

            return null;
        });

        $this->closeReport();

        if ($flagged !== null) {
            session()->flash('order_error', __("dashboard.orders.$flagged"));

            return;
        }

        session()->flash('order_status', __('dashboard.orders.report_success'));
    }

    public function askWithdraw(int $listingId): void
    {
        $this->confirmingWithdrawId = Auth::user()->listings()->whereKey($listingId)->firstOrFail()->id;
    }

    public function cancelWithdraw(): void
    {
        $this->confirmingWithdrawId = null;
    }

    /** Seller pulls their own listing: only pending/accepted and only with no in-flight order. */
    public function withdraw(int $listingId): void
    {
        $listing = Auth::user()->listings()->whereKey($listingId)->firstOrFail();
        $this->confirmingWithdrawId = null;

        try {
            // Lock the listing row, then check for live orders and transition in ONE transaction.
            $blocked = DB::transaction(function () use ($listing): bool {
                Listing::whereKey($listing->id)->lockForUpdate()->value('status');

                if ($this->liveOrderQuery([$listing->id])->exists()) {
                    return true;
                }

                $listing->withdraw(); // guarded transition; re-reads status under lock

                return false;
            });
        } catch (\DomainException) {
            session()->flash('listing_error', __('dashboard.listings.withdraw_not_allowed'));

            return;
        }

        if ($blocked) {
            session()->flash('listing_error', __('dashboard.listings.withdraw_has_order'));

            return;
        }

        session()->flash('listing_status', __('dashboard.listings.withdraw_success'));
    }

    /**
     * Seller sales: one row per escrow hold the seller owns (the hold amount is the seller's net =
     * order subtotal). Status is derived from the hold row + its order, never stored:
     *  voided     hold void (double-use / event cancel / refund)
     *  released   hold released (a payout row exists)
     *  releasable hold pending, order attended, available_at <= now, no open buyer issue,
     *             and no cancelled event (releasePayout would refuse it)
     *  held       anything else still pending
     * Totals are grouped by currency (never summed across currencies).
     *
     * @return array{rows: \Illuminate\Support\Collection, totals: array<string, array{held: Money, released: Money}>}
     */
    protected function earnings($user): array
    {
        $holds = Transaction::where('user_id', $user->id)
            ->where('type', Transaction::TYPE_ESCROW_HOLD)
            ->with(['order.items.listing.event', 'order.items.listing.sector'])
            ->latest('id')
            ->get();

        $totals = [];
        $rows = $holds->map(function (Transaction $hold) use (&$totals) {
            $order = $hold->order;
            $eventCancelled = (bool) $order?->items->contains(fn ($it) => $it->listing?->event?->isCancelled());
            $status = match (true) {
                $hold->status === Transaction::STATUS_VOID => 'voided',
                $hold->status === Transaction::STATUS_RELEASED => 'released',
                $order?->status === Order::STATUS_ATTENDED
                    && ! $order->hasOpenIssue()
                    && ! $eventCancelled
                    && $hold->available_at !== null
                    && $hold->available_at->lte(now()) => 'releasable',
                default => 'held',
            };

            $amount = $hold->amount();
            $cur = $hold->currency;
            $totals[$cur] ??= ['held' => Money::zero($cur), 'released' => Money::zero($cur)];
            if ($status === 'released') {
                $totals[$cur]['released'] = $totals[$cur]['released']->plus($amount);
            } elseif ($status !== 'voided') {
                $totals[$cur]['held'] = $totals[$cur]['held']->plus($amount);
            }

            return (object) [
                'order' => $order,
                'listing' => $order?->items->first()?->listing,
                'amount' => $amount,
                'status' => $status,
                'available_at' => $hold->available_at,
                'released_at' => $order?->payout_released_at,
                'issue_open' => (bool) $order?->hasOpenIssue(),
            ];
        });

        ksort($totals);

        return ['rows' => $rows, 'totals' => $totals];
    }

    public function resendVerification(): void
    {
        $user = Auth::user();

        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
            session()->flash('verify_status', __('dashboard.verify_banner.resent'));
        }
    }

    /**
     * Order items on these listings whose order is still live. A pending order whose reservation
     * has lapsed (and has no manual payment awaiting review) is abandoned, so it does not block.
     */
    protected function liveOrderQuery(array $listingIds)
    {
        return OrderItem::whereIn('listing_id', $listingIds)->whereHas('order', function ($q) {
            $q->whereIn('status', Order::ACTIVE_STATUSES)
                ->where(function ($q) {
                    $q->where('status', '!=', Order::STATUS_PENDING)
                        ->orWhere('reserved_until', '>', now())
                        ->orWhereHas('payments', fn ($p) => $p->where('status', \App\Models\Payment::STATUS_PENDING_REVIEW));
                });
        });
    }

    /** Listing ids the seller may withdraw right now (pending/accepted with no active order). One query. */
    protected function withdrawableIds($listings): array
    {
        $candidates = $listings->whereIn('status', [Listing::STATUS_PENDING, Listing::STATUS_ACCEPTED])->pluck('id');
        if ($candidates->isEmpty()) {
            return [];
        }

        $blocked = $this->liveOrderQuery($candidates->all())->pluck('listing_id');

        return $candidates->diff($blocked)->values()->all();
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.dashboard.index', [
            'user' => $user,
            // Distinct page names so the two paginators never collide.
            'orders' => $user->orders()->with(['items.listing.event.venue.city', 'items.listing.sector', 'payments'])
                ->latest()->paginate(10, ['*'], 'ordersPage'),
            'listings' => $listings = $user->listings()->with('event')->latest()->paginate(10, ['*'], 'listingsPage'),
            // Whole-account counts for the tab badges / stat cards (the paginators only hold one page).
            'ordersTotal' => $user->orders()->count(),
            'listingsTotal' => $user->listings()->count(),
            'upcomingCount' => $user->orders()->whereIn('status', [Order::STATUS_PAID, Order::STATUS_ATTENDED])->count(),
            'activeListingsCount' => $user->listings()->whereIn('status', [Listing::STATUS_PENDING, Listing::STATUS_ACCEPTED])->count(),
            'withdrawableIds' => $this->withdrawableIds($listings->getCollection()),
            'earnings' => ($user->is_seller && $this->tab === 'earnings') ? $this->earnings($user) : null,
            'countries' => Country::where('is_active', true)->orderBy('sort_order')->get(),
            'cities' => $this->country_id
                ? City::where('country_id', $this->country_id)->where('is_active', true)->orderBy('sort_order')->get()
                : collect(),
        ])->title(__('dashboard.title').' — '.__('layout.brand'))
            ->layoutData(['description' => __('seo.dashboard')]);
    }
}
