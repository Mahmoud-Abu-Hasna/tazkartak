<?php

namespace Tests\Feature;

use App\Livewire\Admin\Events as AdminEvents;
use App\Livewire\Checkout;
use App\Models\City;
use App\Models\Country;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Venue;
use App\Services\Checkout\OrderService;
use App\Services\Payments\PaymentGateway;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IntegrityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function listing(): Listing
    {
        return Listing::where('status', Listing::STATUS_ACCEPTED)->with('event.country')->first();
    }

    protected function buyer(): User
    {
        return User::factory()->create(['is_buyer' => true]);
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    protected function startEventAt($when, Listing $listing): Listing
    {
        $listing->event->forceFill(['starts_at' => $when])->save();

        return $listing->fresh('event.country');
    }

    // ---- 3.1 -------------------------------------------------------------

    public function test_reserve_refused_for_event_past_grace_window(): void
    {
        $listing = $this->startEventAt(now()->subHours(config('app.checkout_event_grace_hours') + 1), $this->listing());

        $this->expectException(\DomainException::class);
        app(OrderService::class)->reserve($listing, $this->buyer());
    }

    public function test_reserve_allowed_for_upcoming_event_and_within_grace(): void
    {
        $listing = $this->startEventAt(now()->addDay(), $this->listing());
        $this->assertSame(Order::STATUS_PENDING, app(OrderService::class)->reserve($listing, $this->buyer())->status);

        Order::query()->update(['reserved_until' => now()->subMinute()]);
        $listing = $this->startEventAt(now()->subHour(), $listing);
        $this->assertSame(Order::STATUS_PENDING, app(OrderService::class)->reserve($listing, $this->buyer())->status);
    }

    public function test_checkout_mount_flashes_event_passed_for_ended_event(): void
    {
        $listing = $this->startEventAt(now()->subDay(), $this->listing());

        Livewire::actingAs($this->buyer())->test(Checkout::class, ['listing' => $listing->id])
            ->assertRedirect();

        $this->assertSame(__('checkout.event_passed'), session('checkout_error'));
    }

    public function test_stale_checkout_page_cannot_pay_after_event_passes(): void
    {
        $listing = $this->startEventAt(now()->addDay(), $this->listing());
        $buyer = $this->buyer();

        $c = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('methodCode', 'whatsapp')
            ->set('whatsappConfirmed', true);

        $this->startEventAt(now()->subDay(), $listing);

        $c->call('pay')->assertRedirect();

        $this->assertSame(__('checkout.event_passed'), session('checkout_error'));
        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(0, $order->payments()->count());
    }

    public function test_stale_checkout_page_online_pay_makes_no_charge_after_event_passes(): void
    {
        $listing = $this->startEventAt(now()->addDay(), $this->listing());
        $buyer = $this->buyer();
        $online = $listing->event->country->activePaymentMethods()->where('is_manual', false)->firstOrFail();

        $c = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('name', 'Test Buyer')
            ->set('email', 'buyer@example.test')
            ->set('methodCode', $online->code);

        $this->startEventAt(now()->subDay(), $listing);

        $this->mock(PaymentGateway::class)->shouldReceive('initiate')->never();

        $c->call('pay')->assertRedirect();

        $this->assertSame(__('checkout.event_passed'), session('checkout_error'));
        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(0, $order->payments()->count());
    }

    public function test_submit_manual_refused_for_past_grace_event_and_creates_no_hold(): void
    {
        $listing = $this->startEventAt(now()->addDay(), $this->listing());
        $buyer = $this->buyer();
        $listing->event->country->paymentMethods()->syncWithoutDetaching([
            PaymentMethod::where('code', 'whatsapp')->value('id') => [
                'is_active' => true, 'sort_order' => 9,
                'config' => json_encode(['whatsapp_number' => '+966500000000']),
            ],
        ]);

        $c = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('methodCode', 'whatsapp')
            ->set('whatsappConfirmed', true);

        $this->startEventAt(now()->subDay(), $listing);
        $transactions = Transaction::count();

        // pay() would refuse first; call the protected manual path directly to hit its locked re-check.
        $component = $c->instance();
        $method = new \ReflectionMethod($component, 'submitManual');
        $method->setAccessible(true);
        $method->invoke($component, PaymentMethod::where('code', 'whatsapp')->firstOrFail());

        $this->assertSame(__('checkout.event_passed'), session('checkout_error'));
        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(0, $order->payments()->count());
        $this->assertSame($transactions, Transaction::count());
    }

    public function test_checkout_window_boundary_is_exact_to_the_second(): void
    {
        $grace = (int) config('app.checkout_event_grace_hours');
        $this->travelTo(now()->startOfSecond());
        $listing = $this->listing();

        $this->startEventAt(now()->subHours($grace), $listing);
        $this->assertFalse($listing->fresh('event')->event->checkoutWindowClosed());

        $this->startEventAt(now()->subHours($grace)->subSecond(), $listing);
        $this->assertTrue($listing->fresh('event')->event->checkoutWindowClosed());

        // And the reserve guard agrees at both edges.
        $this->startEventAt(now()->subHours($grace), $listing);
        $this->assertSame(Order::STATUS_PENDING, app(OrderService::class)->reserve($listing->fresh('event.country'), $this->buyer())->status);

        Order::query()->update(['reserved_until' => now()->subMinute()]);
        $listing = $this->startEventAt(now()->subHours($grace)->subSecond(), $listing);
        $this->expectException(\DomainException::class);
        app(OrderService::class)->reserve($listing, $this->buyer());
    }

    // ---- 3.2 -------------------------------------------------------------

    protected function otherCountryVenue(Event $event): Venue
    {
        $other = Country::where('id', '!=', $event->country_id)->firstOrFail();
        $city = City::where('country_id', $other->id)->firstOrFail();

        return Venue::create(['city_id' => $city->id, 'name_ar' => 'مكان', 'name_en' => 'Other Venue']);
    }

    protected function sameCountryVenue(Event $event): Venue
    {
        $city = City::where('country_id', $event->country_id)->firstOrFail();

        return Venue::create(['city_id' => $city->id, 'name_ar' => 'مكان', 'name_en' => 'Same Venue']);
    }

    protected function editSave(Event $event, Venue $venue)
    {
        // Seeded events sit on a parent category that now has subcategories; drive the cascade
        // by picking a child of that parent (leaf invariant is enforced by Events::save()).
        $parent = $event->category->parent_id ? $event->category->parent : $event->category;
        $leaf = $parent->children()->firstOrFail();

        return Livewire::actingAs($this->admin())->test(AdminEvents::class)
            ->call('edit', $event->id)
            ->set('category_parent_id', $parent->id)
            ->set('event_category_id', $leaf->id)
            ->set('venue_id', $venue->id)
            ->call('save');
    }

    public function test_event_with_listings_cannot_move_to_another_country(): void
    {
        $event = $this->listing()->event;
        $venue = $this->otherCountryVenue($event);

        $this->editSave($event, $venue)->assertHasErrors('venue_id');

        $event->refresh();
        $this->assertNotSame($venue->id, $event->venue_id);
    }

    public function test_event_with_listings_can_move_within_same_country(): void
    {
        $event = $this->listing()->event;
        $venue = $this->sameCountryVenue($event);

        $this->editSave($event, $venue)->assertHasNoErrors();

        $this->assertSame($venue->id, $event->fresh()->venue_id);
    }

    public function test_listing_free_event_can_move_to_another_country(): void
    {
        $event = $this->listing()->event;
        $event->listings()->delete();
        $venue = $this->otherCountryVenue($event);

        $this->editSave($event, $venue)->assertHasNoErrors();

        $event->refresh();
        $this->assertSame($venue->id, $event->venue_id);
        $this->assertSame($venue->city->country_id, $event->country_id);
    }

    // ---- 3.3 -------------------------------------------------------------

    public function test_deleting_an_event_with_listings_is_blocked_by_the_database(): void
    {
        $event = $this->listing()->event;
        $count = $event->listings()->count();

        try {
            $event->delete();
            $this->fail('Deleting an event with listings must be refused.');
        } catch (QueryException) {
            // expected: restrictOnDelete
        }

        $this->assertNotNull(Event::find($event->id));
        $this->assertSame($count, Listing::where('event_id', $event->id)->count());
    }
}
