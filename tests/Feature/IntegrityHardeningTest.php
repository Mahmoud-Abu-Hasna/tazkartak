<?php

namespace Tests\Feature;

use App\Livewire\Admin\Events as AdminEvents;
use App\Livewire\Checkout;
use App\Models\City;
use App\Models\Country;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Models\Venue;
use App\Services\Checkout\OrderService;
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
        return Livewire::actingAs($this->admin())->test(AdminEvents::class)
            ->call('edit', $event->id)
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
