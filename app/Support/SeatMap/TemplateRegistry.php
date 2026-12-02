<?php

namespace App\Support\SeatMap;

/**
 * Static registry of seat-map layout templates (metadata only, no SVG).
 * Slot codes are the contract for the SVG partials and for sector seeding.
 * Anchors are in the 0..400 x 0..300 viewBox space.
 */
final class TemplateRegistry
{
    /** @var array<string, LayoutTemplate>|null */
    private static ?array $cache = null;

    /** @return array<string, LayoutTemplate> */
    public static function all(): array
    {
        return self::$cache ??= self::build();
    }

    public static function has(string $key): bool
    {
        return isset(self::all()[$key]);
    }

    public static function get(string $key): ?LayoutTemplate
    {
        return self::all()[$key] ?? null;
    }

    /** @return array<int, string> */
    public static function slotCodes(string $key): array
    {
        return self::get($key)?->slotCodes() ?? [];
    }

    /** @return array<string, LayoutTemplate> */
    private static function build(): array
    {
        // [centralGraphic, [[code, color, anchorX, anchorY], ...]]
        $defs = [
            'football_stadium' => ['pitch', [
                ['VIPW', '#7C3AED', 200, 262],
                ['VIPE', '#7C3AED', 200, 38],
                ['NL', '#2563EB', 110, 38],
                ['NU', '#0EA5E9', 290, 38],
                ['SL', '#2563EB', 110, 262],
                ['SU', '#0EA5E9', 290, 262],
                ['EL', '#16A34A', 360, 110],
                ['EU', '#65A30D', 360, 190],
                ['WL', '#16A34A', 40, 110],
                ['WU', '#65A30D', 40, 190],
                ['GA', '#F59E0B', 40, 150],
            ]],
            'concert_stage' => ['stage', [
                ['VIP', '#7C3AED', 200, 90],
                ['PIT', '#DC2626', 200, 140],
                ['FL', '#F59E0B', 120, 150],
                ['FC', '#F97316', 200, 190],
                ['FR', '#F59E0B', 280, 150],
                ['SL', '#2563EB', 50, 150],
                ['SR', '#2563EB', 350, 150],
                ['UL', '#0EA5E9', 100, 255],
                ['UC', '#16A34A', 200, 255],
                ['UR', '#0EA5E9', 300, 255],
            ]],
            'arena_center' => ['ring', [
                ['RING', '#DC2626', 200, 150],
                ['VIP', '#7C3AED', 200, 95],
                ['NL', '#F59E0B', 200, 60],
                ['SL', '#F59E0B', 200, 240],
                ['EL', '#2563EB', 310, 150],
                ['WL', '#2563EB', 90, 150],
                ['NU', '#0EA5E9', 200, 30],
                ['SU', '#0EA5E9', 200, 270],
                ['EU', '#16A34A', 370, 150],
                ['WU', '#16A34A', 30, 150],
            ]],
            'athletics_track' => ['track', [
                ['VIP', '#7C3AED', 200, 255],
                ['MSL', '#2563EB', 130, 275],
                ['MSU', '#0EA5E9', 270, 275],
                ['BSL', '#16A34A', 130, 25],
                ['BSU', '#65A30D', 270, 25],
                ['CE', '#F59E0B', 375, 150],
                ['CW', '#F59E0B', 25, 150],
                ['INF', '#F97316', 200, 150],
            ]],
            'tennis_court' => ['court', [
                ['VIP', '#7C3AED', 200, 65],
                ['CSN', '#DC2626', 200, 95],
                ['CSS', '#DC2626', 200, 205],
                ['LE', '#2563EB', 340, 150],
                ['LW', '#2563EB', 60, 150],
                ['UN', '#0EA5E9', 200, 30],
                ['US', '#16A34A', 200, 270],
            ]],
        ];

        $out = [];
        foreach ($defs as $key => [$graphic, $slots]) {
            $out[$key] = new LayoutTemplate(
                key: $key,
                nameKey: "seatmap.templates.{$key}",
                centralGraphic: $graphic,
                slots: array_map(fn (array $s) => [
                    'code' => $s[0],
                    'nameKey' => "seatmap.slots.{$key}.{$s[0]}",
                    'color' => $s[1],
                    'anchor' => [$s[2], $s[3]],
                ], $slots),
            );
        }

        return $out;
    }
}
