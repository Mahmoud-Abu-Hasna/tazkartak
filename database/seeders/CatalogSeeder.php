<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventSector;
use App\Models\Listing;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['slug' => 'sports', 'name_ar' => 'رياضة', 'name_en' => 'Sports'],
            ['slug' => 'concerts', 'name_ar' => 'حفلات', 'name_en' => 'Concerts'],
            ['slug' => 'theatre', 'name_ar' => 'مسرح', 'name_en' => 'Theatre'],
            ['slug' => 'family', 'name_ar' => 'عائلي', 'name_en' => 'Family'],
        ];
        foreach ($categories as $i => $c) {
            EventCategory::updateOrCreate(['slug' => $c['slug']], $c + ['sort_order' => $i]);
        }

        $sports = EventCategory::where('slug', 'sports')->first();
        $concerts = EventCategory::where('slug', 'concerts')->first();
        $family = EventCategory::where('slug', 'family')->first();

        $seller = User::where('email', 'seller@tazkartak.test')->first();

        // Standard sector template (single source of seat/sector codes).
        $sectorTemplate = fn (int $r1, int $g, int $b, int $a) => [
            ['code' => 'R1', 'name_ar' => 'الفئة الحمراء', 'name_en' => 'Red Category', 'color' => '#D62246', 'base_price_minor' => $r1],
            ['code' => 'G1', 'name_ar' => 'الفئة الخضراء 1', 'name_en' => 'Green Category 1', 'color' => '#00875A', 'base_price_minor' => $g],
            ['code' => 'G2', 'name_ar' => 'الفئة الخضراء 2', 'name_en' => 'Green Category 2', 'color' => '#2FA37C', 'base_price_minor' => (int) round($g * 0.9)],
            ['code' => 'B1', 'name_ar' => 'الفئة الزرقاء 1', 'name_en' => 'Blue Category 1', 'color' => '#2563EB', 'base_price_minor' => $b],
            ['code' => 'B2', 'name_ar' => 'الفئة الزرقاء 2', 'name_en' => 'Blue Category 2', 'color' => '#4F83F1', 'base_price_minor' => (int) round($b * 0.9)],
            ['code' => 'A', 'name_ar' => 'المدرجات العامة', 'name_en' => 'General Admission', 'color' => '#6B7280', 'base_price_minor' => $a],
        ];

        $events = [
            // Saudi Arabia (SAR, exp 2)
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $sports,
                'venue' => ['name_ar' => 'ملعب المملكة أرينا', 'name_en' => 'Kingdom Arena'],
                'title_ar' => 'نهائي كأس السوبر', 'title_en' => 'Super Cup Final',
                'team_a_ar' => 'الهلال', 'team_a_en' => 'Al Hilal',
                'team_b_ar' => 'النصر', 'team_b_en' => 'Al Nassr',
                'days' => 21, 'prices' => [75000, 45000, 30000, 15000], 'featured' => true,
            ],
            [
                'country' => 'SA', 'city_en' => 'Jeddah', 'category' => $concerts,
                'venue' => ['name_ar' => 'سيتي ووك جدة', 'name_en' => 'Jeddah City Walk'],
                'title_ar' => 'حفل موسم جدة', 'title_en' => 'Jeddah Season Concert',
                'days' => 35, 'prices' => [60000, 40000, 28000, 12000], 'featured' => true,
            ],
            // UAE (AED, exp 2)
            [
                'country' => 'AE', 'city_en' => 'Dubai', 'category' => $concerts,
                'venue' => ['name_ar' => 'كوكا كولا أرينا', 'name_en' => 'Coca-Cola Arena'],
                'title_ar' => 'ليلة دبي الموسيقية', 'title_en' => 'Dubai Music Night',
                'days' => 28, 'prices' => [55000, 38000, 26000, 11000], 'featured' => true,
            ],
            // Kuwait (KWD, exp 3)
            [
                'country' => 'KW', 'city_en' => 'Kuwait City', 'category' => $family,
                'venue' => ['name_ar' => 'مسرح الدسمة', 'name_en' => 'Al Dasma Theatre'],
                'title_ar' => 'عرض العائلة الكبير', 'title_en' => 'The Big Family Show',
                'days' => 18, 'prices' => [40000, 25000, 15000, 6000], 'featured' => false,
            ],
        ];

        // Option B demo: a per-venue floorplan whose data-sector areas match the
        // standard sector template codes (R1, G1, G2, B1, B2, A).
        $kingdomArenaMap = <<<'SVG'
            <svg viewBox="0 0 400 320" class="w-full select-none" role="group">
                <g data-sector="R1"><rect x="40" y="15" width="320" height="46" rx="8" fill="#D62246"></rect><text x="200" y="44" text-anchor="middle" fill="#fff" font-size="16" font-weight="700">R1</text></g>
                <g data-sector="G1"><rect x="40" y="70" width="56" height="160" rx="8" fill="#00875A"></rect><text x="68" y="155" text-anchor="middle" fill="#fff" font-size="16" font-weight="700">G1</text></g>
                <g data-sector="G2"><rect x="304" y="70" width="56" height="160" rx="8" fill="#2FA37C"></rect><text x="332" y="155" text-anchor="middle" fill="#fff" font-size="16" font-weight="700">G2</text></g>
                <rect x="110" y="95" width="180" height="110" rx="10" fill="#f3eaff" stroke="#cbc4cf" stroke-width="2"></rect>
                <text x="200" y="155" text-anchor="middle" fill="#49454e" font-size="12" font-weight="600">PITCH</text>
                <g data-sector="B1"><rect x="110" y="214" width="84" height="56" rx="8" fill="#2563EB"></rect><text x="152" y="247" text-anchor="middle" fill="#fff" font-size="16" font-weight="700">B1</text></g>
                <g data-sector="B2"><rect x="206" y="214" width="84" height="56" rx="8" fill="#4F83F1"></rect><text x="248" y="247" text-anchor="middle" fill="#fff" font-size="16" font-weight="700">B2</text></g>
                <g data-sector="A"><rect x="40" y="279" width="320" height="30" rx="8" fill="#6B7280"></rect><text x="200" y="300" text-anchor="middle" fill="#fff" font-size="14" font-weight="700">A</text></g>
            </svg>
            SVG;

        foreach ($events as $data) {
            $country = Country::where('code', $data['country'])->first();
            $city = City::where('country_id', $country->id)->where('name_en', $data['city_en'])->first();

            $venue = Venue::updateOrCreate(
                ['city_id' => $city->id, 'name_en' => $data['venue']['name_en']],
                $data['venue'] + ['is_active' => true],
            );

            if ($data['venue']['name_en'] === 'Kingdom Arena') {
                $venue->update(['map_svg' => $kingdomArenaMap]);
            }

            $event = Event::updateOrCreate(
                ['slug' => Str::slug($data['title_en']).'-'.strtolower($data['country'])],
                [
                    'event_category_id' => $data['category']->id,
                    'venue_id' => $venue->id,
                    'country_id' => $country->id,
                    'title_ar' => $data['title_ar'],
                    'title_en' => $data['title_en'],
                    'team_a_ar' => $data['team_a_ar'] ?? null,
                    'team_a_en' => $data['team_a_en'] ?? null,
                    'team_b_ar' => $data['team_b_ar'] ?? null,
                    'team_b_en' => $data['team_b_en'] ?? null,
                    'starts_at' => Carbon::now()->addDays($data['days'])->setTime(20, 0),
                    'doors_open_at' => Carbon::now()->addDays($data['days'])->setTime(18, 30),
                    'status' => 'published',
                    'is_featured' => $data['featured'],
                ],
            );

            [$r1, $g, $b, $a] = $data['prices'];
            $sectors = $sectorTemplate($r1, $g, $b, $a);
            $sectorCount = count($sectors);
            foreach ($sectors as $i => $sector) {
                $created = EventSector::updateOrCreate(
                    ['event_id' => $event->id, 'code' => $sector['code']],
                    $sector + [
                        'capacity' => 500,
                        'sort_order' => $i,
                        'shape' => EventSector::bowlShape($i, $sectorCount),
                    ],
                );

                // A couple of demo accepted listings per sector's top tiers.
                if ($seller && in_array($sector['code'], ['R1', 'G1'], true)) {
                    Listing::updateOrCreate(
                        [
                            'event_id' => $event->id,
                            'event_sector_id' => $created->id,
                            'seller_id' => $seller->id,
                        ],
                        [
                            'quantity' => $sector['code'] === 'R1' ? 2 : 1,
                            'is_adjacent' => $sector['code'] === 'R1',
                            'price_minor' => (int) round($sector['base_price_minor'] * 1.1),
                            'currency' => $country->currency_code,
                            'status' => Listing::STATUS_ACCEPTED,
                            'reviewed_at' => now(),
                        ],
                    );
                }
            }
        }
    }
}
