<?php

namespace Tests\Feature;

use App\Livewire\Admin\Listings as AdminListings;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminListingReviewTest extends TestCase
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

    protected function pendingListing(): Listing
    {
        $listing = Listing::first();
        $listing->forceFill(['status' => Listing::STATUS_PENDING])->save();

        return $listing;
    }

    public function test_non_admins_cannot_reach_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect(route('login')); // guest → login

        $buyer = User::factory()->create(['is_admin' => false]);
        $this->actingAs($buyer)->get('/admin')->assertForbidden();
        $this->actingAs($buyer)->get('/admin/listings')->assertForbidden();
    }

    public function test_admin_can_open_the_panel(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk();
        $this->actingAs($this->admin())->get('/admin/listings')->assertOk();
    }

    public function test_admin_can_accept_a_pending_listing(): void
    {
        $listing = $this->pendingListing();

        Livewire::actingAs($this->admin())->test(AdminListings::class)
            ->call('accept', $listing->id);

        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status);
        $this->assertNotNull($listing->fresh()->reviewed_at);
    }

    public function test_admin_reject_requires_a_reason_and_records_it(): void
    {
        $listing = $this->pendingListing();

        Livewire::actingAs($this->admin())->test(AdminListings::class)
            ->call('startReject', $listing->id)
            ->call('reject')
            ->assertHasErrors('rejectReason'); // empty reason rejected

        Livewire::actingAs($this->admin())->test(AdminListings::class)
            ->call('startReject', $listing->id)
            ->set('rejectReason', 'Uploaded a screenshot, not the original PDF.')
            ->call('reject')
            ->assertHasNoErrors();

        $listing->refresh();
        $this->assertSame(Listing::STATUS_REJECTED, $listing->status);
        $this->assertSame('Uploaded a screenshot, not the original PDF.', $listing->rejection_reason);
    }
}
