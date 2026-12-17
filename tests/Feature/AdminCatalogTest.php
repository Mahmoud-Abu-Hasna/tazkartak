<?php

namespace Tests\Feature;

use App\Livewire\Admin\Events as AdminEvents;
use App\Livewire\Admin\PaymentMethods as AdminPaymentMethods;
use App\Livewire\Admin\Users as AdminUsers;
use App\Models\Country;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    public function test_admin_can_toggle_user_roles_and_status_but_not_their_own(): void
    {
        $seller = User::where('email', 'seller@tazkartak.test')->firstOrFail();

        Livewire::actingAs($this->admin())->test(AdminUsers::class)
            ->call('toggleFlag', $seller->id, 'is_admin')
            ->call('toggleStatus', $seller->id);

        $this->assertTrue($seller->fresh()->is_admin);
        $this->assertSame('blocked', $seller->fresh()->status);

        // Cannot modify your own account — the self-toggle is blocked (403), state unchanged.
        $admin = $this->admin();
        try {
            Livewire::actingAs($admin)->test(AdminUsers::class)->call('toggleStatus', $admin->id);
        } catch (\Throwable) {
            // abort(403) may surface as an exception in the test harness — either way:
        }
        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_admin_can_create_an_event_and_manage_its_sectors(): void
    {
        $venue = Venue::with('city')->first();
        $parent = EventCategory::topLevel()->has('children')->firstOrFail();
        $sub = $parent->children()->firstOrFail();

        $component = Livewire::actingAs($this->admin())->test(AdminEvents::class)
            ->call('create')
            ->set('title_ar', 'مباراة اختبارية')
            ->set('title_en', 'Test Match')
            ->set('category_parent_id', $parent->id)
            ->set('event_category_id', $sub->id)
            ->set('venue_id', $venue->id)
            ->set('starts_at', now()->addWeek()->format('Y-m-d\TH:i'))
            ->set('status', 'published')
            ->call('save')
            ->assertHasNoErrors();

        $event = Event::where('title_en', 'Test Match')->first();
        $this->assertNotNull($event);
        $this->assertSame($sub->id, (int) $event->event_category_id);
        $this->assertSame((int) $venue->city->country_id, (int) $event->country_id); // country follows venue

        $component->set('newSector.code', 'VIP')
            ->set('newSector.name_ar', 'كبار الشخصيات')
            ->set('newSector.name_en', 'VIP')
            ->set('newSector.color', '#241442')
            ->set('newSector.base_price', 500)
            ->call('addSector')
            ->assertHasNoErrors();

        $sector = $event->sectors()->where('code', 'VIP')->first();
        $this->assertNotNull($sector);
        $this->assertNotNull($sector->shape); // geometry re-flowed
        $this->assertSame(50000, $sector->base_price_minor); // 500 × 10^2 (SAR)
    }

    public function test_admin_can_edit_country_vat_and_payment_methods(): void
    {
        $kw = Country::where('code', 'KW')->firstOrFail();
        $mada = \App\Models\PaymentMethod::where('code', 'mada')->firstOrFail();

        Livewire::actingAs($this->admin())->test(AdminPaymentMethods::class)
            ->set("vat.{$kw->id}", 500)
            ->call('saveVat', $kw->id)
            ->call('togglePaymentMethod', $kw->id, $mada->id);

        $this->assertSame(500, (int) $kw->fresh()->vat_bps);
        $this->assertTrue($kw->fresh()->activePaymentMethods()->where('payment_methods.code', 'mada')->exists());
    }

    public function test_catalog_pages_render_for_admin(): void
    {
        foreach (['/admin/events', '/admin/payment-methods', '/admin/users'] as $url) {
            $this->actingAs($this->admin())->get($url)->assertOk();
        }
    }
}
