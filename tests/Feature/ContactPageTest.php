<?php

namespace Tests\Feature;

use App\Livewire\Pages\Contact;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    public function test_the_contact_page_renders_with_its_channels(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSeeText(__('pages.contact.title'))
            ->assertSeeText(__('pages.contact.channels_whatsapp'))
            ->assertSeeText(__('pages.contact.channels_phone'));
    }

    public function test_submitting_a_valid_enquiry_persists_a_message_and_confirms(): void
    {
        Livewire::test(Contact::class)
            ->set('name', 'Sara Tester')
            ->set('email', 'sara@example.com')
            ->set('phone', '500000000')
            ->set('subject', 'refund')
            ->set('message', 'I would like a refund for my cancelled booking please.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('name', '');

        $this->assertDatabaseCount('contact_messages', 1);

        $msg = ContactMessage::first();
        $this->assertSame('Sara Tester', $msg->name);
        $this->assertSame('refund', $msg->subject);
        $this->assertFalse($msg->is_high_priority);
        $this->assertStringStartsWith('TK-', $msg->reference);
        $this->assertSame('en', $msg->locale);
        // Country context is captured, never hardcoded.
        $this->assertNotNull($msg->country_id);
    }

    public function test_a_gate_enquiry_is_flagged_high_priority(): void
    {
        Livewire::test(Contact::class)
            ->set('name', 'Urgent Fan')
            ->set('email', 'fan@example.com')
            ->set('subject', 'gate')
            ->set('message', 'I am stuck at the gate right now and cannot get in!')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertTrue(ContactMessage::first()->is_high_priority);
    }

    public function test_invalid_submissions_are_rejected_and_nothing_is_saved(): void
    {
        Livewire::test(Contact::class)
            ->set('name', '')
            ->set('email', 'not-an-email')
            ->set('subject', 'nope')          // not a known subject key
            ->set('message', 'too short')      // under the 10-char minimum
            ->call('submit')
            ->assertHasErrors(['name', 'email', 'subject', 'message']);

        $this->assertDatabaseCount('contact_messages', 0);
    }
}
