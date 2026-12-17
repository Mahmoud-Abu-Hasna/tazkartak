<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Venue;
use App\Services\Checkout\OrderService;
use App\Services\Escrow\EscrowService;
use App\Services\Payments\PaymentResult;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Rich, client-facing demo data on top of the curated catalog: a broad user base,
 * orders across every lifecycle state (money routed through EscrowService so the
 * ledger is consistent and the double-use penalty stays detectable), disputes and
 * buyer-reported issues, contact messages, and extra listing states.
 *
 * Self-resetting: it truncates the transactional tables it owns and rebuilds its own
 * showcase listings every run, so re-seeding is idempotent and never conflicts with a
 * previous run or with the catalog seeder.
 */
class ShowcaseSeeder extends Seeder
{
    private EscrowService $escrow;

    /** Emails of sellers this seeder owns (their listings are wiped + rebuilt each run). */
    private const SHOW_SELLER_EMAILS = [
        'show-seller1@tazkartak.test',
        'show-seller2@tazkartak.test',
        'show-seller3@tazkartak.test',
        'show-seller4@tazkartak.test',
    ];

    /** Coupons whose redemption counts this seeder re-derives from the orders it creates. */
    private const DRIVEN_COUPONS = ['WELCOME10', 'FANS15'];

    public function run(): void
    {
        // Demo/showcase data must never seed into the test database: it pollutes the
        // empty-slate assumptions of feature tests (order/transaction/contact-message
        // counts, FK-protected listings). Tests seed only the curated catalog + users.
        if (app()->environment('testing')) {
            return;
        }

        $this->escrow = app(EscrowService::class);

        $this->resetTransactionalData();

        $showSellers = $this->seedSellers();
        $buyers = $this->seedBuyers();

        $futureEvents = Event::query()
            ->whereNull('cancelled_at')->where('status', 'published')
            ->where('starts_at', '>=', now())->orderBy('id')->get();
        $startedEvents = Event::query()
            ->whereNull('cancelled_at')
            ->where('starts_at', '<', now())->orderBy('id')->get();

        if ($futureEvents->isEmpty() || $startedEvents->isEmpty() || $buyers->isEmpty()) {
            return; // catalog not seeded yet; nothing to build on
        }

        $cancelledEvent = $this->seedCancellableEvent();

        $this->seedExtraListingStates($futureEvents, $showSellers);
        $this->seedOrders($buyers, $showSellers, $futureEvents, $startedEvents, $cancelledEvent);
        $this->seedContactMessages($buyers);
    }

    /**
     * Wipe everything this seeder generates so a re-run produces one clean, consistent
     * dataset. Catalog events/sectors/listings and the base users are left untouched.
     */
    private function resetTransactionalData(): void
    {
        Schema::withoutForeignKeyConstraints(function () {
            foreach (['transactions', 'payments', 'order_items', 'orders', 'contact_messages'] as $table) {
                DB::table($table)->truncate();
            }
        });

        // Remove this seeder's own listings (its sellers); recreate them fresh below.
        $sellerIds = User::whereIn('email', self::SHOW_SELLER_EMAILS)->pluck('id');
        if ($sellerIds->isNotEmpty()) {
            Listing::whereIn('seller_id', $sellerIds)->delete();
        }

        // Any catalog listing left 'sold' by a previous run returns to the market.
        Listing::where('status', Listing::STATUS_SOLD)->update(['status' => Listing::STATUS_ACCEPTED]);

        // The dedicated cancellable demo event is recreated each run.
        Event::where('slug', 'showcase-cancelled-concert-sa')->delete();

        // Redemption counts for the coupons THIS seeder drives are re-derived by the
        // orders below; the "used-up" demo coupon (FIRST100) keeps its seeded count.
        Coupon::whereIn('code', self::DRIVEN_COUPONS)->update(['redeemed_count' => 0]);
    }

    /** @return \Illuminate\Support\Collection<int,User> */
    private function seedSellers()
    {
        $sa = City::whereHas('country', fn ($q) => $q->where('code', 'SA'))->where('name_en', 'Riyadh')->first();
        $saId = $sa?->country_id;

        $names = [
            'show-seller1@tazkartak.test' => 'متجر تذاكر الخليج',
            'show-seller2@tazkartak.test' => 'وكالة النخبة للتذاكر',
            'show-seller3@tazkartak.test' => 'بائع موثوق • أحمد',
            'show-seller4@tazkartak.test' => 'منصة المشجّع',
        ];

        $sellers = collect();
        foreach ($names as $email => $name) {
            $sellers->push(User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
                'locale' => 'ar',
                'status' => 'active',
                'country_id' => $saId,
                'city_id' => $sa?->id,
                'is_seller' => true,
                'is_buyer' => true,
                'email_verified_at' => now(),
            ]));
        }

        return $sellers;
    }

    /** A broad buyer base with Gulf names, multi-country, and spread sign-up dates. */
    private function seedBuyers()
    {
        $byCode = fn (string $code) => City::whereHas('country', fn ($q) => $q->where('code', $code));
        $cities = [
            'SA' => $byCode('SA')->get(),
            'AE' => $byCode('AE')->get(),
            'KW' => $byCode('KW')->get(),
        ];

        // [name, country, blocked?]
        $people = [
            ['محمد الشمري', 'SA', false], ['نورة العتيبي', 'SA', false],
            ['خالد الدوسري', 'SA', false], ['ريم الزهراني', 'SA', false],
            ['فيصل المطيري', 'SA', false], ['العنود السبيعي', 'SA', false],
            ['سلطان الحربي', 'SA', false], ['جواهر القرني', 'SA', false],
            ['بندر الغامدي', 'SA', true], ['لمياء العنزي', 'SA', false],
            ['تركي الشهري', 'SA', false], ['هيفاء البقمي', 'SA', false],
            ['عبدالعزيز النعيمي', 'AE', false], ['مريم المنصوري', 'AE', false],
            ['سعيد الكعبي', 'AE', false], ['يوسف العجمي', 'KW', false],
            ['فجر الصباح', 'KW', false], ['Omar Haddad', 'SA', false],
        ];

        $buyers = collect();
        foreach ($people as $i => [$name, $code, $blocked]) {
            $pool = $cities[$code];
            $city = $pool->isNotEmpty() ? $pool[$i % $pool->count()] : null;
            $created = now()->subDays(random_int(0, 13))->setTime(random_int(8, 22), random_int(0, 59));

            $buyer = User::updateOrCreate(['email' => 'buyer'.($i + 1).'@tazkartak.test'], [
                'name' => $name,
                'password' => Hash::make('password'),
                'locale' => 'ar',
                'status' => $blocked ? 'blocked' : 'active',
                'country_id' => $city?->country_id,
                'city_id' => $city?->id,
                'is_buyer' => true,
                'is_seller' => false,
                'email_verified_at' => random_int(0, 4) ? now() : null,
            ]);

            // Spread sign-ups across the dashboard's 14-day window.
            DB::table('users')->where('id', $buyer->id)->update(['created_at' => $created, 'updated_at' => $created]);

            if (! $blocked) {
                $buyers->push($buyer);
            }
        }

        return $buyers;
    }

    /** A dedicated, cancelled event so the refund flow has real data (kept off the storefront). */
    private function seedCancellableEvent(): Event
    {
        $sa = \App\Models\Country::where('code', 'SA')->first();
        $city = City::where('country_id', $sa->id)->where('name_en', 'Riyadh')->first();
        $category = EventCategory::where('slug', 'concerts')->first();
        $venue = Venue::updateOrCreate(
            ['city_id' => $city->id, 'name_en' => 'King Fahd Cultural Hall'],
            ['name_ar' => 'قاعة الملك فهد الثقافية', 'name_en' => 'King Fahd Cultural Hall', 'is_active' => true],
        );

        $event = Event::create([
            'event_category_id' => $category->id,
            'venue_id' => $venue->id,
            'country_id' => $sa->id,
            'slug' => 'showcase-cancelled-concert-sa',
            'title_ar' => 'أمسية ملغاة (عرض تجريبي للاسترداد)',
            'title_en' => 'Cancelled Gala (refund demo)',
            'starts_at' => now()->addDays(12)->setTime(20, 0),
            'doors_open_at' => now()->addDays(12)->setTime(18, 30),
            'status' => 'published',
            'is_featured' => false,
        ]);

        foreach (['R1' => 90000, 'G1' => 55000] as $code => $price) {
            $event->sectors()->create([
                'code' => $code,
                'name_ar' => $code === 'R1' ? 'الفئة الحمراء' : 'الفئة الخضراء',
                'name_en' => $code === 'R1' ? 'Red Category' : 'Green Category',
                'color' => $code === 'R1' ? '#D62246' : '#00875A',
                'base_price_minor' => $price,
                'capacity' => 500,
                'sort_order' => $code === 'R1' ? 0 : 1,
            ]);
        }

        return $event;
    }

    /** Pending-review, rejected and withdrawn listings so the admin Listings screen is full. */
    private function seedExtraListingStates($futureEvents, $showSellers): void
    {
        $specs = [
            [Listing::STATUS_PENDING, null],
            [Listing::STATUS_PENDING, null],
            [Listing::STATUS_PENDING, null],
            [Listing::STATUS_REJECTED, 'بيانات التذكرة غير مطابقة / السعر أعلى من المسموح'],
            [Listing::STATUS_REJECTED, 'ملف PDF غير واضح'],
            [Listing::STATUS_WITHDRAWN, null],
            [Listing::STATUS_WITHDRAWN, null],
        ];

        foreach ($specs as $i => [$status, $reason]) {
            $event = $futureEvents[$i % $futureEvents->count()];
            $seller = $showSellers[$i % $showSellers->count()];
            $sector = $event->sectors()->orderBy('sort_order')->skip($i % 3)->first() ?? $event->sectors()->first();
            $event->loadMissing('country');

            Listing::create([
                'event_id' => $event->id,
                'event_sector_id' => $sector->id,
                'seller_id' => $seller->id,
                'quantity' => random_int(1, 3),
                'is_adjacent' => (bool) random_int(0, 1),
                'price_minor' => (int) round($sector->base_price_minor * 1.08),
                'currency' => $event->country->currency_code,
                'status' => $status,
                'rejection_reason' => $reason,
                'reviewed_at' => $status === Listing::STATUS_PENDING ? null : now(),
                'seat_info_ar' => 'بلوك '.random_int(100, 140).' • الصف '.random_int(2, 20),
                'seat_info_en' => 'Block '.random_int(100, 140).' • Row '.random_int(2, 20),
            ]);
        }
    }

    private function seedOrders($buyers, $showSellers, $futureEvents, $startedEvents, Event $cancelledEvent): void
    {
        $sectorCursor = 0;
        $sellerCursor = 0;
        $buyerCursor = 0;

        // A fresh, unique accepted listing for one order (one listing is sold once).
        $accepted = function (Event $event, float $factor = 1.0) use (&$sectorCursor, &$sellerCursor, $showSellers): Listing {
            $sectors = $event->sectors()->orderBy('sort_order')->get();
            $sector = $sectors[$sectorCursor % max(1, $sectors->count())];
            $seller = $showSellers[$sellerCursor % $showSellers->count()];
            $sectorCursor++;
            $sellerCursor++;
            $event->loadMissing('country');

            return Listing::create([
                'event_id' => $event->id,
                'event_sector_id' => $sector->id,
                'seller_id' => $seller->id,
                'quantity' => random_int(1, 3),
                'is_adjacent' => (bool) random_int(0, 1),
                'price_minor' => (int) round($sector->base_price_minor * $factor),
                'currency' => $event->country->currency_code,
                'status' => Listing::STATUS_ACCEPTED,
                'reviewed_at' => now(),
                'seat_info_ar' => 'بلوك '.random_int(100, 140).' • الصف '.random_int(2, 20),
                'seat_info_en' => 'Block '.random_int(100, 140).' • Row '.random_int(2, 20),
            ]);
        };

        $nextBuyer = function () use ($buyers, &$buyerCursor): User {
            return $buyers[$buyerCursor++ % $buyers->count()];
        };

        $pick = fn ($events, int $i) => $events[$i % $events->count()];

        // ── Released: event already happened, attendance confirmed, payout paid out ──
        for ($i = 0; $i < 10; $i++) {
            $event = $pick($startedEvents, $i);
            $listing = $accepted($event, [0.95, 1.0, 1.05][$i % 3]);
            $coupon = $i % 4 === 0 ? Coupon::findByCode('WELCOME10') : null;
            $order = $this->makeOrder($listing, $nextBuyer(), $coupon);

            $this->pay($order, $this->methodFor($order));
            $this->escrow->confirmAttendance($order->fresh());
            // Make the window elapsed, then release.
            $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)
                ->update(['available_at' => now()->subDays(2)]);
            $this->escrow->releasePayout($order->fresh());

            $day = $event->starts_at->copy()->subDays(random_int(2, 9));
            $this->backdate($order->fresh(), $day, attended: $day->copy()->addDays(random_int(1, 2)), released: $day->copy()->addDays(random_int(3, 5)));
        }

        // ── Attended: in escrow, awaiting payout. Half releasable (window elapsed), half not ──
        for ($i = 0; $i < 8; $i++) {
            $event = $pick($startedEvents, $i + 1);
            $listing = $accepted($event);
            $order = $this->makeOrder($listing, $nextBuyer());

            $this->pay($order, $this->methodFor($order));
            $this->escrow->confirmAttendance($order->fresh());

            if ($i % 2 === 0) {
                // Releasable now: appears in the admin "releasable" queue + dashboard tile.
                $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)
                    ->update(['available_at' => now()->subDay()]);
            }

            $day = $event->starts_at->copy()->subDays(random_int(2, 8));
            $this->backdate($order->fresh(), $day, attended: $day->copy()->addDays(random_int(1, 2)));
        }

        // ── Attended with an open buyer-reported issue (pauses auto-payout) ──
        for ($i = 0; $i < 2; $i++) {
            $event = $pick($startedEvents, $i);
            $listing = $accepted($event);
            $order = $this->makeOrder($listing, $nextBuyer());

            $this->pay($order, $this->methodFor($order));
            $this->escrow->confirmAttendance($order->fresh());

            $notes = ['البوابة رفضت التذكرة عند الدخول', 'المقعد لا يطابق الوصف في الإعلان'];
            $order->forceFill([
                'issue_reported_at' => now()->subHours(random_int(2, 30)),
                'issue_note' => $notes[$i],
            ])->save();

            $day = $event->starts_at->copy()->subDays(random_int(2, 6));
            $this->backdate($order->fresh(), $day, attended: $day->copy()->addDay());
        }

        // ── Paid / held: upcoming event, money in escrow (SAR + AED + KWD for a multi-currency dashboard) ──
        for ($i = 0; $i < 13; $i++) {
            $event = $pick($futureEvents, $i * 3); // stride to hit different countries/events
            $listing = $accepted($event, [1.0, 1.1, 0.98][$i % 3]);
            $coupon = in_array($i, [1, 6, 9], true) ? Coupon::findByCode('FANS15') : null;
            $order = $this->makeOrder($listing, $nextBuyer(), $coupon);

            $this->pay($order, $this->methodFor($order));
            $this->backdate($order->fresh(), now()->subDays(random_int(0, 13))->setTime(random_int(9, 22), random_int(0, 59)));
        }

        // ── Extra AED / KWD held orders so the multi-currency dashboard reads clearly ──
        foreach (['AE' => 3, 'KW' => 2] as $code => $n) {
            $events = $futureEvents->filter(fn (Event $e) => optional($e->loadMissing('country')->country)->code === $code)->values();
            for ($i = 0; $i < $n && $events->isNotEmpty(); $i++) {
                $listing = $accepted($events[$i % $events->count()], [1.0, 1.1, 0.97][$i % 3]);
                $order = $this->makeOrder($listing, $nextBuyer());
                $this->pay($order, $this->methodFor($order));
                $this->backdate($order->fresh(), now()->subDays(random_int(0, 13))->setTime(random_int(9, 22), 0));
            }
        }

        // ── Disputed: 120% double-use penalty. Two pending, one already collected ──
        for ($i = 0; $i < 3; $i++) {
            $event = $pick($startedEvents, $i);
            $listing = $accepted($event);
            $order = $this->makeOrder($listing, $nextBuyer());

            $this->pay($order, $this->methodFor($order));
            $this->escrow->confirmAttendance($order->fresh());
            $this->escrow->flagDoubleUse($order->fresh());

            if ($i === 2) {
                // Penalty collected: pending → released.
                $order->transactions()->where('type', Transaction::TYPE_PENALTY)
                    ->where('status', Transaction::STATUS_PENDING)
                    ->update(['status' => Transaction::STATUS_RELEASED, 'available_at' => now()]);
            }

            $day = $event->starts_at->copy()->subDays(random_int(2, 7));
            $this->backdate($order->fresh(), $day, attended: $day->copy()->addDay());
        }

        // ── Refunded: event cancelled while funds were held ──
        for ($i = 0; $i < 3; $i++) {
            $listing = $accepted($cancelledEvent, [1.0, 1.05][$i % 2]);
            $order = $this->makeOrder($listing, $nextBuyer());
            $this->pay($order, $this->methodFor($order));
            $this->backdate($order->fresh(), now()->subDays(random_int(1, 10))->setTime(random_int(9, 20), 0));
        }
        $cancelledEvent->markCancelled();
        foreach (Order::whereHas('items.listing', fn ($q) => $q->where('event_id', $cancelledEvent->id))->get() as $order) {
            $this->escrow->refundForCancelledEvent($order);
        }

        // ── Pending manual (bank transfer) payments awaiting admin review ──
        for ($i = 0; $i < 4; $i++) {
            $event = $pick($futureEvents, $i + 1);
            $listing = $accepted($event);
            $order = $this->makeOrder($listing, $nextBuyer());

            Payment::create([
                'order_id' => $order->id,
                'gateway' => 'manual',
                'gateway_reference' => 'MAN-'.Str::upper(Str::random(8)),
                'method_code' => 'bank_transfer',
                'amount_minor' => $order->total_minor,
                'currency' => $order->currency,
                'status' => Payment::STATUS_PENDING_REVIEW,
                'raw_response' => ['note' => 'buyer uploaded transfer proof'],
            ]);
            $order->forceFill(['reserved_until' => now()->addMinutes(random_int(5, 40))])->save();
            $this->backdate($order->fresh(), now()->subDays(random_int(0, 2))->setTime(random_int(10, 20), 0), keepPaidAt: false);
        }

        // ── Plain pending reservations (checkout abandoned mid-flow) ──
        for ($i = 0; $i < 2; $i++) {
            $event = $pick($futureEvents, $i + 5);
            $listing = $accepted($event);
            $order = $this->makeOrder($listing, $nextBuyer());
            $order->forceFill(['reserved_until' => now()->addMinutes(random_int(2, 9))])->save();
        }
    }

    /** Build a pending order + item with server-computed amounts (mirrors OrderService::reserve). */
    private function makeOrder(Listing $listing, User $buyer, ?Coupon $coupon = null): Order
    {
        $listing->loadMissing('event.country');
        $country = $listing->event->country;
        $currency = $listing->currency;
        $qty = (int) $listing->quantity;
        $vatBps = (int) ($country->vat_bps ?? 0);
        $subtotal = (int) $listing->price_minor * $qty;
        $discount = $coupon ? $coupon->discountFor($subtotal, $currency) : 0;
        $bd = OrderService::priceBreakdown((int) $listing->price_minor, $qty, $vatBps, $discount);

        return DB::transaction(function () use ($listing, $buyer, $country, $currency, $qty, $bd, $coupon, $discount) {
            $order = Order::create([
                'order_number' => 'TK-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'buyer_id' => $buyer->id,
                'country_id' => $country->id,
                'currency' => $currency,
                'coupon_code' => $discount > 0 ? $coupon->code : null,
                'subtotal_minor' => $bd['subtotal'],
                'discount_minor' => $bd['discount'],
                'vat_minor' => $bd['vat'],
                'service_fee_minor' => $bd['service_fee'],
                'total_minor' => $bd['total'],
                'status' => Order::STATUS_PENDING,
                'reserved_until' => now()->addMinutes(OrderService::RESERVATION_MINUTES),
            ]);

            $order->items()->create([
                'listing_id' => $listing->id,
                'seller_id' => $listing->seller_id,
                'quantity' => $qty,
                'unit_price_minor' => (int) $listing->price_minor,
                'line_total_minor' => $bd['subtotal'],
                'currency' => $currency,
            ]);

            return $order;
        });
    }

    /** Settle a pending order through the real escrow hold (sells the listing, writes the ledger). */
    private function pay(Order $order, string $methodCode): void
    {
        Payment::create([
            'order_id' => $order->id,
            'gateway' => 'fake',
            'gateway_reference' => 'INIT-'.Str::upper(Str::random(8)),
            'method_code' => $methodCode,
            'amount_minor' => $order->total_minor,
            'currency' => $order->currency,
            'status' => Payment::STATUS_INITIATED,
        ]);

        $result = new PaymentResult(
            success: true,
            reference: 'PAY-'.Str::upper(Str::random(10)),
            amountMinor: (int) $order->total_minor,
            currency: $order->currency,
            raw: ['demo' => true],
        );

        $this->escrow->holdOnPayment($order->fresh(), $result, 'fake');

        if ($order->coupon_code) {
            Coupon::where('code', $order->coupon_code)->increment('redeemed_count');
        }
    }

    /** First active payment method for the order's country (never hardcoded). */
    private function methodFor(Order $order): string
    {
        $code = DB::table('country_payment_method')
            ->join('payment_methods', 'payment_methods.id', '=', 'country_payment_method.payment_method_id')
            ->where('country_payment_method.country_id', $order->country_id)
            ->where('payment_methods.is_manual', false)
            ->orderBy('country_payment_method.sort_order')
            ->value('payment_methods.code');

        return $code ?: 'visa_mastercard';
    }

    /**
     * Shift an order (and its items/payments/transactions) back in time so the dashboard
     * charts and period-over-period deltas read as a living marketplace.
     */
    private function backdate(Order $order, Carbon $day, ?Carbon $attended = null, ?Carbon $released = null, bool $keepPaidAt = true): void
    {
        $day = $day->min(now());
        $ts = ['created_at' => $day, 'updated_at' => $day];

        DB::table('orders')->where('id', $order->id)->update($ts);
        DB::table('order_items')->where('order_id', $order->id)->update($ts);
        DB::table('payments')->where('order_id', $order->id)->update($ts);
        DB::table('transactions')->where('order_id', $order->id)->update($ts);

        if ($keepPaidAt && $order->paid_at) {
            DB::table('orders')->where('id', $order->id)->update(['paid_at' => $day]);
            DB::table('payments')->where('order_id', $order->id)
                ->where('status', Payment::STATUS_PAID)->update(['paid_at' => $day]);
        }

        if ($attended) {
            DB::table('orders')->where('id', $order->id)->update(['attended_confirmed_at' => $attended->min(now())]);
        }
        if ($released) {
            DB::table('orders')->where('id', $order->id)->update(['payout_released_at' => $released->min(now())]);
        }
    }

    private function seedContactMessages($buyers): void
    {
        $sa = \App\Models\Country::where('code', 'SA')->first();
        $ae = \App\Models\Country::where('code', 'AE')->first();

        // [subject, high priority, handled, name, message, country]
        $messages = [
            ['gate', true, false, 'ماجد الرشيد', 'أنا الآن عند بوابة الملعب والتذكرة لا تُقرأ، أحتاج مساعدة عاجلة!', $sa],
            ['gate', true, true, 'دانة الفيصل', 'تم حل مشكلتي عند البوابة، شكراً لفريق الطوارئ.', $sa],
            ['payout', false, false, 'بائع موثوق • أحمد', 'متى يتم تحويل مستحقاتي عن الطلب TK بعد تأكيد الحضور؟', $sa],
            ['refund', false, false, 'نورة العتيبي', 'أرغب في طلب استرداد بسبب إلغاء الفعالية.', $sa],
            ['refund', false, true, 'سعيد الكعبي', 'شكراً، تم استرداد المبلغ بنجاح.', $ae],
            ['report', false, false, 'خالد الدوسري', 'أريد الإبلاغ عن إعلان تذكرة سعره مبالغ فيه.', $sa],
            ['general', false, true, 'Omar Haddad', 'Great platform — a suggestion: add Apple Wallet passes.', $sa],
            ['general', false, false, 'فيصل المطيري', 'هل تدعمون البيع في مدن أخرى قريباً؟', $sa],
            ['payout', false, true, 'منصة المشجّع', 'استفسار عن رسوم المنصة على المبيعات.', $sa],
            ['general', false, false, 'مريم المنصوري', 'استفسار عام حول طريقة الشراء من الإمارات.', $ae],
        ];

        $admin = User::where('is_admin', true)->first();

        foreach ($messages as $i => [$subject, $high, $handled, $name, $body, $country]) {
            $buyer = $buyers->get($i % max(1, $buyers->count()));
            $created = now()->subDays(random_int(0, 12))->setTime(random_int(8, 22), random_int(0, 59));

            $msg = ContactMessage::create([
                'user_id' => random_int(0, 1) ? $buyer?->id : null,
                'country_id' => $country?->id,
                'name' => $name,
                'email' => 'contact'.($i + 1).'@example.com',
                'phone' => '+9665'.random_int(10000000, 99999999),
                'subject' => $subject,
                'message' => $body,
                'reference' => 'TK-'.strtoupper(Str::random(6)),
                'is_high_priority' => $high,
                'status' => $handled ? ContactMessage::STATUS_HANDLED : ContactMessage::STATUS_NEW,
                'is_handled' => $handled,
                'handled_at' => $handled ? $created->copy()->addHours(random_int(1, 20)) : null,
                'handled_by' => $handled ? $admin?->id : null,
                'locale' => 'ar',
            ]);

            DB::table('contact_messages')->where('id', $msg->id)->update(['created_at' => $created, 'updated_at' => $created]);
        }
    }
}
