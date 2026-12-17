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

        // The default seed includes showcase enquiries; start from an empty inbox.
        \Illuminate\Support\Facades\DB::table('contact_messages')->delete();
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

    public function test_mark_handled_syncs_status_and_is_idempotent(): void
    {
        $msg = ContactMessage::create([
            'name' => 'A', 'email' => 'a@example.com', 'subject' => 'other',
            'message' => 'Hello there, this is a test message.', 'reference' => 'TZ-TEST-1',
            'status' => ContactMessage::STATUS_NEW,
        ]);
        $admin = User::where('is_admin', true)->firstOrFail();
        $other = User::factory()->create(['is_admin' => true]);
        $other->assignRole('staff');

        Livewire::actingAs($admin)->test(ContactMessages::class)->call('markHandled', $msg->id);
        $first = $msg->fresh();
        $this->assertTrue($first->is_handled);
        $this->assertSame(ContactMessage::STATUS_HANDLED, $first->status);

        $this->travel(2)->hours();
        Livewire::actingAs($other)->test(ContactMessages::class)->call('markHandled', $msg->id);
        $second = $msg->fresh();
        $this->assertEquals($first->handled_at, $second->handled_at);
        $this->assertSame($admin->id, $second->handled_by);
    }

    public function test_inbox_is_admin_only(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.contact-messages'))->assertForbidden();
        $this->actingAs(User::where('is_admin', true)->firstOrFail())->get(route('admin.contact-messages'))->assertOk();
    }
}
