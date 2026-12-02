<?php

namespace App\Support\SeatMap;

use App\Models\Event;
use App\Models\EventSector;
use Illuminate\Support\Facades\DB;

/**
 * One-off, idempotent backfill: gives pre-seat-map events a layout template.
 * Old generic sectors are KEPT so existing listings stay valid.
 */
final class LayoutBackfill
{
    /** category slug => template key */
    public const CATEGORY_MAP = [
        'sports' => 'football_stadium',
        'concerts' => 'concert_stage',
        'theatre' => 'concert_stage',
        'family' => 'concert_stage',
    ];

    /** @return array{touched:array<int,int>,skipped:array<int,string>} event id lists */
    public static function run(): array
    {
        $touched = [];
        $skipped = [];

        Event::with(['venue', 'category', 'sectors'])->orderBy('id')->each(function (Event $event) use (&$touched, &$skipped) {
            if (filled($event->layout_key)) {
                $skipped[$event->id] = 'has_layout_key';

                return;
            }
            if (filled($event->venue?->map_svg)) {
                $skipped[$event->id] = 'custom_svg';

                return;
            }
            $key = self::CATEGORY_MAP[$event->category?->slug ?? ''] ?? null;
            if (! $key || ! TemplateRegistry::has($key)) {
                $skipped[$event->id] = 'unknown_category';

                return;
            }

            DB::transaction(function () use ($event, $key) {
                $old = $event->sectors->sortBy('sort_order')->values();
                $oldCount = $old->count();

                foreach (TemplateRegistry::get($key)->slots as $i => $slot) {
                    $src = $oldCount ? $old[min($i, $oldCount - 1)] : null;

                    $sector = EventSector::firstOrNew(['event_id' => $event->id, 'code' => $slot['code']]);
                    $isNew = ! $sector->exists;
                    $sector->fill([
                        'name_ar' => __($slot['nameKey'], [], 'ar'),
                        'name_en' => __($slot['nameKey'], [], 'en'),
                        'color' => $slot['color'],
                        'sort_order' => $i,
                        'shape' => null,
                    ]);
                    if ($isNew && $src) {
                        $sector->base_price_minor = $src->base_price_minor;
                        $sector->capacity = $src->capacity;
                    }
                    $sector->save();
                }

                $event->forceFill(['layout_key' => $key])->save();
            });

            $touched[] = $event->id;
        });

        return ['touched' => $touched, 'skipped' => $skipped];
    }
}
