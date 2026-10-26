<?php

namespace Tests\Feature;

use App\Livewire\Pages\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_trust_pages_render_for_guests(): void
    {
        $this->get(route('about'))->assertOk()->assertSee(__('pages.about.title'));
        $this->get(route('faq'))->assertOk()->assertSee(__('pages.faq.title'));
        $this->get(route('contact'))->assertOk()->assertSee(__('pages.contact.title'));
    }

    public function test_pages_have_no_nafath_or_national_id_copy(): void
    {
        foreach (['about', 'faq', 'contact'] as $page) {
            $res = $this->get(route($page));
            $res->assertDontSee('نفاذ');
            $res->assertDontSee('Nafath');
            $res->assertDontSee('الهوية الوطنية');
        }
    }

    public function test_faq_shows_questions(): void
    {
        $this->app->setLocale('en');
        $this->get(route('faq'))->assertOk()->assertSee('barcode');
    }

    public function test_contact_form_validates(): void
    {
        Livewire::test(Contact::class)
            ->call('submit')
            ->assertHasErrors(['name', 'email', 'subject', 'message']);
    }

    public function test_contact_form_routes_gate_issues_as_high_priority(): void
    {
        $component = Livewire::test(Contact::class)
            ->set('name', 'Test User')
            ->set('email', 'u@example.com')
            ->set('subject', 'gate')
            ->set('message', 'The gate scanner rejected my ticket at the stadium entrance.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('highPriority', true);

        $this->assertNotNull($component->get('reference'));
    }
}
