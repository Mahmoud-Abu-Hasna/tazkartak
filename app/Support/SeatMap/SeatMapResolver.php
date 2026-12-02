<?php

namespace App\Support\SeatMap;

use App\Models\Event;

class SeatMapResolver
{
    /**
     * Decide how an event's seat map renders.
     * Precedence: event.layout_key -> venue.default_layout_key -> venue.map_svg
     * -> sectors with shape (bowl) -> tiers. Unknown keys are treated as unset.
     *
     * @return array{kind:string,key?:string,svg?:string}
     */
    public static function resolve(Event $event): array
    {
        $venue = $event->venue;

        foreach ([$event->layout_key, $venue?->default_layout_key] as $key) {
            if (is_string($key) && $key !== '' && TemplateRegistry::has($key)) {
                return ['kind' => 'template', 'key' => $key];
            }
        }

        if ($venue && filled($venue->map_svg)) {
            return ['kind' => 'custom_svg', 'svg' => $venue->map_svg];
        }

        if ($event->sectors->contains(fn ($s) => ! empty($s->shape))) {
            return ['kind' => 'bowl'];
        }

        return ['kind' => 'tiers'];
    }
}
