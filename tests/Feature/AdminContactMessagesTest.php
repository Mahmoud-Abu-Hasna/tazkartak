<?php

namespace Tests\Feature;

use App\Livewire\Admin\ContactMessages;
use App\Livewire\Pages\Contact;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminContactMessagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    public function test_submitted_enquiry_appears_in_the_inbox_and_can_be_marked_handled(): void
    {
        Livewire::test(Contact::class)
            ->set('name', 'Sara Tester')->set('email', 'sara@example.com')
            ->set('subject', 'refund')
            ->set('message', 'I would like a refund for my cancelled booking please.')
            ->call('submit')->assertHasNoErrors();

        $msg = ContactMessage::firstOrFail();
        $this->assertFalse($msg->is_handled);
        $admin = User::where('is_admin', true)->firstOrFail();

        $inbox = Livewire::actingAs($admin)->test(ContactMessages::class)
            ->assertSee($msg->reference)
            ->assertSee('Sara Tester')
            ->call('view', $msg->id)
            ->assertSee('I would like a refund')
            ->call('markHandled', $msg->id);

        $fresh = $msg->fresh();
        $this->assertTrue($fresh->is_handled);
        $this->assertNotNull($fresh->handled_at);
        $this->assertSame($admin->id, $fresh->handled_by);

        // Handled messages leave the default "open" view but show under "handled".
        $inbox->set('viewingId', null)->assertDontSee($msg->reference)
            ->set('filter', 'handled')->assertSee($msg->reference);
    }

    public function test_inbox_is_admin_only(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.contact-messages'))->assertForbidden();
        $this->actingAs(User::where('is_admin', true)->firstOrFail())->get(route('admin.contact-messages'))->assertOk();
    }
}
