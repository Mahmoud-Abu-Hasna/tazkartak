<?php

namespace Tests\Feature;

use App\Livewire\Admin\Events as AdminEvents;
use App\Livewire\Event\Show;
use App\Models\Country;
use App\Models\Event;
use App\Models\EventSector;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Gaps beyond AdminCatalogTest: edit event, edit/delete sectors, exponent-aware pricing, public single-source. */
class AdminEventSectorsTest extends TestCase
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

    protected function event(string $title = 'Saudi Classic'): Event
    {
        return Event::where('title_en', $title)->firstOrFail();
    }

    protected function editing(Event $event)
    {
        return Livewire::actingAs($this->admin())->test(AdminEvents::class)->call('edit', $event->id);
    }

    public function test_admin_can_edit_an_event_without_changing_its_slug_or_country(): void
    {
        $event = $this->event();
        [$slug, $country] = [$event->slug, $event->country_id];

        // Seeded events sit on a parent that now has subcategories: editing requires a leaf.
        $sub = $event->category->children()->firstOrFail();

        $this->editing($event)
            ->set('event_category_id', $sub->id)
            ->set('title_en', 'Saudi Classic Renamed')
            ->set('title_ar', 'الكلاسيكو المعدل')
            ->call('save')
            ->assertHasNoErrors();

        $fresh = $event->fresh();
        $this->assertSame('Saudi Classic Renamed', $fresh->title_en);
        $this->assertSame($slug, $fresh->slug);
        $this->assertSame($country, $fresh->country_id);
    }

    public function test_event_validation_rejects_missing_titles_and_non_latin_english_title(): void
    {
        $this->editing($this->event())
            ->set('title_ar', '')
            ->set('title_en', 'عنوان')
            ->call('save')
            ->assertHasErrors(['title_ar', 'title_en']);
    }

    public function test_duplicate_sector_code_on_the_same_event_is_rejected(): void
    {
        $event = $this->event();
        $count = $event->sectors()->count();

        $c = $this->editing($event)
            ->set('newSector.code', 'R1')
            ->set('newSector.name_ar', 'س')->set('newSector.name_en', 'Dup')
            ->set('newSector.color', '#112233')->set('newSector.base_price', 10)->set('newSector.capacity', 10)
            ->call('addSector')
            ->assertHasErrors('newSector.code');

        $this->assertSame($count, $event->sectors()->count());

        // A new code is stored UPPERCASE (single-source: one canonical spelling).
        $c->set('newSector.code', 'zz9')->call('addSector')->assertHasNoErrors();
        $this->assertTrue($event->sectors()->where('code', 'ZZ9')->exists());
    }

    public function test_duplicate_sector_code_in_a_different_case_is_rejected_cleanly(): void
    {
        $event = $this->event();
        $count = $event->sectors()->count();

        // "r1" collides with the existing "R1": it must fail validation (codes are normalised to
        // uppercase first), not pass the unique rule and 500 at the DB constraint.
        $this->editing($event)
            ->set('newSector.code', 'r1')
            ->set('newSector.name_ar', 'س')->set('newSector.name_en', 'Lower')
            ->set('newSector.color', '#112233')->set('newSector.base_price', 10)->set('newSector.capacity', 10)
            ->call('addSector')
            ->assertHasErrors('newSector.code');

        $this->assertSame($count, $event->sectors()->count());
    }

    public function test_sector_code_may_repeat_across_different_events(): void
    {
        $other = Event::where('id', '!=', $this->event()->id)->firstOrFail();

        $this->editing($other)
            ->set('newSector.code', 'XYZ')->set('newSector.name_ar', 'س')->set('newSector.name_en', 'X')
            ->set('newSector.color', '#112233')->set('newSector.base_price', 10)->set('newSector.capacity', 10)
            ->call('addSector')->assertHasNoErrors();
        $this->editing($this->event())
            ->set('newSector.code', 'XYZ')->set('newSector.name_ar', 'س')->set('newSector.name_en', 'X')
            ->set('newSector.color', '#112233')->set('newSector.base_price', 10)->set('newSector.capacity', 10)
            ->call('addSector')->assertHasNoErrors();

        $this->assertSame(2, EventSector::where('code', 'XYZ')->count());
    }

    public function test_sector_edit_converts_price_with_the_countrys_exponent_and_rejects_bad_input(): void
    {
        $kw = Country::where('code', 'KW')->firstOrFail();
        $event = Event::where('country_id', $kw->id)->firstOrFail();
        $sector = $event->sectors()->firstOrFail();

        $this->editing($event)
            ->call('startEditSector', $sector->id)
            ->set('editSector.base_price', 12.5)
            ->call('saveSector', $sector->id)
            ->assertHasNoErrors();
        $this->assertSame(12500, $sector->fresh()->base_price_minor); // KWD: 3 decimals

        $this->editing($event)
            ->call('startEditSector', $sector->id)
            ->set('editSector.color', 'not-a-colour')
            ->set('editSector.base_price', -5)
            ->call('saveSector', $sector->id)
            ->assertHasErrors(['editSector.color', 'editSector.base_price']);
        $this->assertSame(12500, $sector->fresh()->base_price_minor);
    }

    public function test_cannot_edit_a_sector_that_belongs_to_another_event(): void
    {
        $event = $this->event();
        $foreign = EventSector::where('event_id', '!=', $event->id)->firstOrFail();

        $this->editing($event)->call('startEditSector', $foreign->id)->assertNotFound();
    }

    public function test_sector_with_listings_cannot_be_deleted_but_an_empty_one_can(): void
    {
        $event = $this->event();
        $used = $event->sectors()->whereHas('listings')->firstOrFail();

        $c = $this->editing($event)->call('deleteSector', $used->id);
        $this->assertTrue(EventSector::whereKey($used->id)->exists());

        $c->set('newSector.code', 'EMP1')->set('newSector.name_ar', 'س')->set('newSector.name_en', 'Empty')
            ->set('newSector.color', '#112233')->set('newSector.base_price', 10)->set('newSector.capacity', 10)
            ->call('addSector')->assertHasNoErrors();
        $empty = $event->sectors()->where('code', 'EMP1')->firstOrFail();
        $c->call('deleteSector', $empty->id);
        $this->assertFalse(EventSector::whereKey($empty->id)->exists());
        $this->assertTrue(EventSector::whereKey($used->id)->exists());
    }

    public function test_public_event_page_reads_the_same_sector_codes_the_admin_manages(): void
    {
        $event = $this->event();

        $this->editing($event)
            ->set('newSector.code', 'VIPX')->set('newSector.name_ar', 'كبار')->set('newSector.name_en', 'VIP Lounge X')
            ->set('newSector.color', '#241442')->set('newSector.base_price', 900)->set('newSector.capacity', 20)
            ->call('addSector')->assertHasNoErrors();

        Livewire::test(Show::class, ['slug' => $event->slug])->assertSee('VIPX')->assertSee('VIP Lounge X');

        $empty = $event->sectors()->where('code', 'VIPX')->firstOrFail();
        $this->editing($event)->call('deleteSector', $empty->id);

        Livewire::test(Show::class, ['slug' => $event->slug])->assertDontSee('VIPX');
    }

    public function test_non_admin_cannot_use_the_events_component(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $event = $this->event();

        Livewire::actingAs($user)->test(AdminEvents::class)->assertForbidden();
        $this->actingAs($user)->get('/admin/events')->assertForbidden();
        $this->assertSame('Saudi Classic', $event->fresh()->title_en);
    }
}
