<?php

namespace Tests\Feature;

use App\Livewire\Admin\Events as AdminEvents;
use App\Models\Event;
use App\Models\EventSector;
use App\Models\Listing;
use App\Models\User;
use App\Support\SeatMap\SeatMapResolver;
use App\Support\SeatMap\TemplateRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SeatMapTemplateTest extends TestCase
{
    use RefreshDatabase;

    private const KEYS = ['football_stadium', 'concert_stage', 'arena_center', 'athletics_track', 'tennis_court'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // The default seed includes showcase demo orders on the first event; these tests delete/replace
        // that event's listings, which the order_items FK would block, so start from an empty transactional slate.
        \Illuminate\Support\Facades\DB::table('transactions')->delete();
        \Illuminate\Support\Facades\DB::table('payments')->delete();
        \Illuminate\Support\Facades\DB::table('order_items')->delete();
        \Illuminate\Support\Facades\DB::table('orders')->delete();
    }

    /** A seeded event with a clean slate: no layout keys, no custom SVG, sectors without shape. */
    private function cleanEvent(): Event
    {
        $event = Event::with(['venue', 'sectors'])->firstOrFail();
        $event->update(['layout_key' => null]);
        $event->venue->update(['default_layout_key' => null, 'map_svg' => null]);
        $event->sectors()->update(['shape' => null]);

        return $event->fresh(['venue', 'sectors']);
    }

    public function test_no_signals_resolves_to_tiers(): void
    {
        $this->assertSame(['kind' => 'tiers'], $this->cleanEvent()->resolvedSeatMap());
    }

    public function test_sector_shapes_resolve_to_bowl(): void
    {
        $event = $this->cleanEvent();
        $event->sectors()->update(['shape' => json_encode(['points' => '0,0 1,1 2,2', 'lx' => 1, 'ly' => 1])]);

        $this->assertSame(['kind' => 'bowl'], $event->fresh(['venue', 'sectors'])->resolvedSeatMap());
    }

    public function test_venue_map_svg_resolves_to_custom_svg_over_bowl(): void
    {
        $event = $this->cleanEvent();
        $event->sectors()->update(['shape' => json_encode(['points' => '0,0 1,1 2,2', 'lx' => 1, 'ly' => 1])]);
        $event->venue->update(['map_svg' => '<g data-sector="R1"></g>']);

        $map = $event->fresh(['venue', 'sectors'])->resolvedSeatMap();
        $this->assertSame('custom_svg', $map['kind']);
        $this->assertSame('<g data-sector="R1"></g>', $map['svg']);
    }

    public function test_venue_default_layout_beats_custom_svg(): void
    {
        $event = $this->cleanEvent();
        $event->venue->update(['map_svg' => '<g data-sector="R1"></g>', 'default_layout_key' => 'concert_stage']);

        $this->assertSame(
            ['kind' => 'template', 'key' => 'concert_stage'],
            $event->fresh(['venue', 'sectors'])->resolvedSeatMap(),
        );
    }

    public function test_event_layout_key_beats_venue_default(): void
    {
        $event = $this->cleanEvent();
        $event->venue->update(['default_layout_key' => 'concert_stage']);
        $event->update(['layout_key' => 'tennis_court']);

        $this->assertSame(
            ['kind' => 'template', 'key' => 'tennis_court'],
            $event->fresh(['venue', 'sectors'])->resolvedSeatMap(),
        );
    }

    public function test_invalid_event_layout_key_falls_through_to_venue_default(): void
    {
        $event = $this->cleanEvent();
        $event->venue->update(['default_layout_key' => 'arena_center']);
        $event->update(['layout_key' => 'not_a_template']);

        $this->assertSame(
            ['kind' => 'template', 'key' => 'arena_center'],
            SeatMapResolver::resolve($event->fresh(['venue', 'sectors'])),
        );
    }

    public function test_invalid_keys_everywhere_fall_through_to_tiers_without_error(): void
    {
        $event = $this->cleanEvent();
        $event->venue->update(['default_layout_key' => 'bogus']);
        $event->update(['layout_key' => 'nope']);

        $this->assertSame(['kind' => 'tiers'], $event->fresh(['venue', 'sectors'])->resolvedSeatMap());
    }

    public function test_registry_has_all_templates_with_unique_nonempty_slot_codes(): void
    {
        $this->assertEqualsCanonicalizing(self::KEYS, array_keys(TemplateRegistry::all()));

        foreach (self::KEYS as $key) {
            $codes = TemplateRegistry::slotCodes($key);
            $this->assertNotEmpty($codes, $key);
            $this->assertSame($codes, array_values(array_unique($codes)), "duplicate codes in {$key}");
        }
    }

    public function test_registry_has_and_get(): void
    {
        foreach (self::KEYS as $key) {
            $this->assertTrue(TemplateRegistry::has($key));
            $this->assertSame($key, TemplateRegistry::get($key)->key);
        }

        $this->assertFalse(TemplateRegistry::has('nope'));
        $this->assertFalse(TemplateRegistry::has(''));
        $this->assertNull(TemplateRegistry::get('nope'));
        $this->assertSame([], TemplateRegistry::slotCodes('nope'));
    }

    private const GRAPHICS = [
        'football_stadium' => 'pitch',
        'concert_stage' => 'stage',
        'arena_center' => 'ring',
        'athletics_track' => 'track',
        'tennis_court' => 'court',
    ];

    public function test_template_event_renders_all_slots_and_graphic_not_bowl(): void
    {
        foreach (self::KEYS as $key) {
            $event = $this->cleanEvent();
            $event->update(['layout_key' => $key]);

            $component = \Livewire\Livewire::test(\App\Livewire\Event\Show::class, ['slug' => $event->slug])
                ->assertSeeHtml('data-graphic="'.self::GRAPHICS[$key].'"')
                ->assertDontSeeHtml('<polygon points=');

            foreach (TemplateRegistry::slotCodes($key) as $code) {
                $component->assertSeeHtml('data-sector="'.$code.'"');
            }
        }
    }

    public function test_bowl_event_still_renders_polygons_without_template(): void
    {
        $event = $this->cleanEvent();
        $event->sectors()->update(['shape' => json_encode(['points' => '0,0 10,10 20,0', 'lx' => 1, 'ly' => 1])]);

        \Livewire\Livewire::test(\App\Livewire\Event\Show::class, ['slug' => $event->slug])
            ->assertSeeHtml('<polygon points=')
            ->assertDontSeeHtml('data-graphic=');
    }

    public function test_partials_match_registry_codes_both_ways(): void
    {
        foreach (self::KEYS as $key) {
            $html = view('components.seatmap.templates.'.$key, ['sectors' => collect(), 'selected' => null])->render();
            preg_match_all('/data-sector="([^"]+)"/', $html, $m);

            $this->assertEqualsCanonicalizing(TemplateRegistry::slotCodes($key), $m[1], "drift in {$key}");
        }
    }

    public function test_price_bubbles_render_for_priced_sectors_only(): void
    {
        $event = $this->cleanEvent();
        $event->update(['layout_key' => 'football_stadium']);
        Listing::where('event_id', $event->id)->delete();
        $event->sectors()->delete();
        $event->sectors()->create([
            'code' => 'NL', 'name_ar' => 'ش', 'name_en' => 'North lower', 'color' => '#2563EB',
            'base_price_minor' => 15000, 'capacity' => 10, 'sort_order' => 1,
        ]);

        \Livewire\Livewire::test(\App\Livewire\Event\Show::class, ['slug' => $event->slug])
            ->assertSeeHtml('data-price-bubble="NL"')
            ->assertDontSeeHtml('data-price-bubble="GA"');
    }

    public function test_every_slot_has_lang_keys_in_both_locales(): void
    {
        foreach (['ar', 'en'] as $locale) {
            foreach (TemplateRegistry::all() as $template) {
                $this->assertNotSame($template->nameKey, __($template->nameKey, [], $locale));
                foreach ($template->slots as $slot) {
                    $this->assertNotSame($slot['nameKey'], __($slot['nameKey'], [], $locale), "{$locale} {$slot['nameKey']}");
                    $this->assertCount(2, $slot['anchor']);
                }
            }
        }
    }

    // ── SM-3: admin workflow ─────────────────────────────────────────────────

    private function adminEditing(Event $event)
    {
        $admin = User::where('is_admin', true)->firstOrFail();

        return Livewire::actingAs($admin)->test(AdminEvents::class)->call('edit', $event->id);
    }

    public function test_apply_layout_creates_slots_and_preserves_price_on_reapply(): void
    {
        $event = $this->cleanEvent();
        Listing::where('event_id', $event->id)->delete();
        $event->sectors()->delete();
        $event->update(['layout_key' => 'football_stadium']);
        $slots = TemplateRegistry::get('football_stadium')->slots;

        $c = $this->adminEditing($event)->call('applyLayout');

        $rows = EventSector::where('event_id', $event->id)->orderBy('sort_order')->get();
        $this->assertCount(count($slots), $rows);
        foreach ($slots as $i => $slot) {
            $row = $rows[$i];
            $this->assertSame($slot['code'], $row->code);
            $this->assertSame($slot['color'], $row->color);
            $this->assertSame(__($slot['nameKey'], [], 'ar'), $row->name_ar);
            $this->assertSame(__($slot['nameKey'], [], 'en'), $row->name_en);
            $this->assertNull($row->base_price_minor);
            $this->assertNull($row->shape);
        }

        $rows[0]->update(['base_price_minor' => 12345, 'capacity' => 99]);
        $c->call('applyLayout');

        $this->assertSame(count($slots), EventSector::where('event_id', $event->id)->count());
        $this->assertSame(12345, $rows[0]->fresh()->base_price_minor);
        $this->assertSame(99, $rows[0]->fresh()->capacity);
    }

    public function test_save_sector_converts_price_with_country_exponent(): void
    {
        $event = $this->cleanEvent();
        $sector = $event->sectors()->first();
        $exp = (int) ($event->country?->currency_exponent ?? 2);

        $this->adminEditing($event)->call('startEditSector', $sector->id)
            ->set('editSector.base_price', 12.5)
            ->set('editSector.capacity', 40)
            ->call('saveSector', $sector->id)
            ->assertHasNoErrors();

        $this->assertSame((int) round(12.5 * 10 ** $exp), $sector->fresh()->base_price_minor);
        $this->assertSame(40, $sector->fresh()->capacity);
    }

    public function test_save_sector_rejects_sector_of_another_event(): void
    {
        $event = $this->cleanEvent();
        $other = EventSector::where('event_id', '!=', $event->id)->firstOrFail();

        $before = $other->fresh()->toArray();
        // Writing a sector id that is not the row currently being edited is refused (422),
        // and a cross-event sector cannot even be opened for edit — either way, no write.
        $this->adminEditing($event)
            ->set('editSector', ['name_ar' => 'x', 'name_en' => 'x', 'color' => '#000000', 'base_price' => 1, 'capacity' => 1])
            ->call('saveSector', $other->id)
            ->assertStatus(422);
        $this->assertSame($before, $other->fresh()->toArray());
    }

    public function test_delete_sector_blocked_by_live_listing_but_allowed_without(): void
    {
        $event = $this->cleanEvent();
        $listing = Listing::where('event_id', $event->id)->firstOrFail();
        $listing->forceFill(['status' => Listing::STATUS_ACCEPTED])->save();
        $blocked = $listing->sector;

        $this->adminEditing($event)->call('deleteSector', $blocked->id);
        $this->assertContains('admin_error', session('_flash.new', []));
        $this->assertDatabaseHas('event_sectors', ['id' => $blocked->id]);
        $this->assertDatabaseHas('listings', ['id' => $listing->id]);

        $listing->forceFill(['status' => Listing::STATUS_SOLD])->save();
        session()->forget('_flash');
        $this->adminEditing($event)->call('deleteSector', $blocked->id);
        $this->assertContains('admin_error', session('_flash.new', []));
        $this->assertDatabaseHas('event_sectors', ['id' => $blocked->id]);

        // Stricter rule: even rejected/withdrawn listings block deletion (FK is RESTRICT).
        foreach ([Listing::STATUS_REJECTED, Listing::STATUS_WITHDRAWN] as $status) {
            $listing->forceFill(['status' => $status])->save();
            session()->forget('_flash');
            $this->adminEditing($event)->call('deleteSector', $blocked->id);
            $this->assertContains('admin_error', session('_flash.new', []));
            $this->assertDatabaseHas('event_sectors', ['id' => $blocked->id]);
        }

        $free = EventSector::create(['event_id' => $event->id, 'code' => 'ZF', 'name_ar' => 'ز', 'name_en' => 'Z', 'color' => '#111111', 'sort_order' => 99]);
        session()->forget('_flash');
        $this->adminEditing($event)->call('deleteSector', $free->id);
        $this->assertNotContains('admin_error', session('_flash.new', []));
        $this->assertDatabaseMissing('event_sectors', ['id' => $free->id]);
    }

    public function test_restrict_fk_prevents_cascade_at_db_level(): void
    {
        $listing = Listing::firstOrFail();

        try {
            $listing->sector->delete();
            $this->fail('Deleting a sector with a listing must be blocked by the FK.');
        } catch (\Illuminate\Database\QueryException) {
            // expected
        }

        $this->assertDatabaseHas('listings', ['id' => $listing->id]);
        $this->assertDatabaseHas('event_sectors', ['id' => $listing->event_sector_id]);
    }

    public function test_backfill_assigns_templates_carries_prices_and_keeps_old_sectors(): void
    {
        $sports = Event::whereHas('category', fn ($q) => $q->where('slug', 'sports'))->firstOrFail();
        $sports->update(['layout_key' => null]);
        $sports->venue->update(['map_svg' => null]);

        $custom = Event::where('id', '!=', $sports->id)->firstOrFail();
        $custom->update(['layout_key' => null]);
        $custom->venue->update(['map_svg' => '<g data-sector="R1"></g>']);

        $old = $sports->sectors()->orderBy('sort_order')->get();
        $oldIds = $old->pluck('id')->all();
        $listingCount = Listing::count();

        $result = \App\Support\SeatMap\LayoutBackfill::run();

        $this->assertContains($sports->id, $result['touched']);
        $this->assertSame('football_stadium', $sports->fresh()->layout_key);
        $this->assertSame('template', $sports->fresh(['venue', 'sectors'])->resolvedSeatMap()['kind']);

        $codes = TemplateRegistry::slotCodes('football_stadium');
        foreach ($codes as $i => $code) {
            $row = EventSector::where('event_id', $sports->id)->where('code', $code)->firstOrFail();
            $src = $old[min($i, $old->count() - 1)];
            $this->assertSame($src->base_price_minor, $row->base_price_minor);
            $this->assertSame($src->capacity, $row->capacity);
            $this->assertNull($row->shape);
        }
        foreach ($oldIds as $id) {
            $this->assertDatabaseHas('event_sectors', ['id' => $id]);
        }
        $this->assertSame($listingCount, Listing::count());

        // Custom-SVG event untouched.
        $this->assertNull($custom->fresh()->layout_key);
        $this->assertSame('custom_svg', $custom->fresh(['venue', 'sectors'])->resolvedSeatMap()['kind']);

        // Idempotent.
        $before = EventSector::count();
        $again = \App\Support\SeatMap\LayoutBackfill::run();
        $this->assertNotContains($sports->id, $again['touched']);
        $this->assertSame($before, EventSector::count());
    }

    public function test_relayout_is_skipped_for_template_events(): void
    {
        $event = $this->cleanEvent();
        $event->update(['layout_key' => 'concert_stage']);
        $existing = $event->sectors()->first();

        $this->adminEditing($event)
            ->set('newSector', ['code' => 'ZZ', 'name_ar' => 'ز', 'name_en' => 'Z', 'color' => '#111111', 'base_price' => 10, 'capacity' => 5])
            ->call('addSector')
            ->assertHasNoErrors();

        $this->assertNull($existing->fresh()->shape);
        $this->assertNull(EventSector::where('event_id', $event->id)->where('code', 'ZZ')->firstOrFail()->shape);
    }

    public function test_relayout_is_skipped_for_venue_default_events(): void
    {
        // Event has no own layout_key but inherits a venue default → still a template event,
        // so adding a sector must NOT write bowl geometry over existing sectors.
        $event = $this->cleanEvent();
        $event->venue->update(['default_layout_key' => 'tennis_court']);
        $event = $event->fresh(['venue', 'sectors']);
        $existing = $event->sectors()->first();

        $this->adminEditing($event)
            ->set('newSector', ['code' => 'ZZ', 'name_ar' => 'ز', 'name_en' => 'Z', 'color' => '#111111', 'base_price' => 10, 'capacity' => 5])
            ->call('addSector')
            ->assertHasNoErrors();

        $this->assertNull($existing->fresh()->shape);
    }

    public function test_switching_layout_instantiates_new_slots_on_save(): void
    {
        // An event that already has football slots is switched to concert and saved:
        // the concert slots must be instantiated without needing a manual Apply click.
        $event = $this->cleanEvent();
        $event->update(['layout_key' => 'football_stadium']);
        $this->adminEditing($event)->call('applyLayout');

        // The seeded category is now a parent with children, so the cascade requires a
        // leaf subcategory to be chosen before the event can be saved.
        $leaf = \App\Models\EventCategory::where('parent_id', $event->event_category_id)->firstOrFail();

        $this->adminEditing($event->fresh())
            ->set('layout_key', 'concert_stage')
            ->set('event_category_id', $leaf->id)
            ->call('save')
            ->assertHasNoErrors();

        $codes = EventSector::where('event_id', $event->id)->pluck('code')->all();
        foreach (TemplateRegistry::slotCodes('concert_stage') as $code) {
            $this->assertContains($code, $codes);
        }
    }
}
