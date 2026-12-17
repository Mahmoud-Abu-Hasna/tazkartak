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
use App\Support\SeatMap\TemplateRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['slug' => 'sports', 'name_ar' => 'رياضة', 'name_en' => 'Sports', 'icon' => 'sports_soccer'],
            ['slug' => 'concerts', 'name_ar' => 'حفلات', 'name_en' => 'Concerts', 'icon' => 'music_note'],
            ['slug' => 'theatre', 'name_ar' => 'مسرح', 'name_en' => 'Theatre', 'icon' => 'theater_comedy'],
            ['slug' => 'family', 'name_ar' => 'عائلي', 'name_en' => 'Family', 'icon' => 'celebration'],
        ];
        foreach ($categories as $i => $c) {
            EventCategory::updateOrCreate(['slug' => $c['slug']], $c + ['sort_order' => $i]);
        }

        // Subcategories (2-level tree). Existing events stay on their top-level categories.
        $subcategories = [
            'sports' => [
                ['slug' => 'football', 'name_ar' => 'كرة القدم', 'name_en' => 'Football', 'icon' => 'sports_soccer'],
                ['slug' => 'basketball', 'name_ar' => 'كرة السلة', 'name_en' => 'Basketball', 'icon' => 'sports_basketball'],
                ['slug' => 'tennis', 'name_ar' => 'التنس', 'name_en' => 'Tennis', 'icon' => 'sports_tennis'],
            ],
            'concerts' => [
                ['slug' => 'arabic-concerts', 'name_ar' => 'حفلات عربية', 'name_en' => 'Arabic Concerts', 'icon' => 'mic'],
                ['slug' => 'international-concerts', 'name_ar' => 'حفلات عالمية', 'name_en' => 'International Concerts', 'icon' => 'public'],
            ],
            'theatre' => [
                ['slug' => 'drama', 'name_ar' => 'دراما', 'name_en' => 'Drama', 'icon' => 'theater_comedy'],
                ['slug' => 'comedy', 'name_ar' => 'كوميديا', 'name_en' => 'Comedy', 'icon' => 'sentiment_very_satisfied'],
            ],
            'family' => [
                ['slug' => 'kids', 'name_ar' => 'أطفال', 'name_en' => 'Kids', 'icon' => 'child_care'],
                ['slug' => 'exhibitions', 'name_ar' => 'معارض', 'name_en' => 'Exhibitions', 'icon' => 'museum'],
            ],
        ];
        foreach ($subcategories as $parentSlug => $children) {
            $parentId = EventCategory::where('slug', $parentSlug)->value('id');
            foreach ($children as $i => $c) {
                EventCategory::updateOrCreate(['slug' => $c['slug']], $c + ['parent_id' => $parentId, 'sort_order' => $i]);
            }
        }

        $sports = EventCategory::where('slug', 'sports')->first();
        $concerts = EventCategory::where('slug', 'concerts')->first();
        $theatre = EventCategory::where('slug', 'theatre')->first();
        $family = EventCategory::where('slug', 'family')->first();

        $seller = User::where('email', 'seller@tazkartak.test')->first();
        // Extra sellers deepen the offer list on featured events (full marketplace).
        $extraSellers = User::whereIn('email', ['seller2@tazkartak.test', 'seller3@tazkartak.test'])
            ->orderBy('id')->get();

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
            // ── Saudi Arabia (SAR, exp 2) ── mirrors the Stitch home reference ──
            // Hero: grand orchestra concert (soonest featured → lands in the hero slot).
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $concerts,
                'venue' => ['name_ar' => 'مسرح محمد عبده أرينا', 'name_en' => 'Mohammed Abdo Arena'],
                'title_ar' => 'أوركسترا روائع الشرق وفنان العرب', 'title_en' => 'Orchestra of Eastern Classics',
                'description_ar' => 'ليلة أسطورية تعانق أصالة النغم الشرقي بمشاركة كبار عازفي الأوركسترا الملكية في حفل استثنائي مكتمل الأركان وبمقاعد حصرية.',
                'description_en' => 'A legendary night blending authentic Eastern melody with the royal orchestra\'s finest players in an exceptional, fully-fledged concert with exclusive seating.',
                'poster' => 'images/events/hero-orchestra.jpg',
                'days' => 2, 'prices' => [120000, 80000, 50000, 25000], 'featured' => true, 'layout_key' => 'concert_stage',
            ],
            // Spotlight: derby match (second-soonest featured → spotlight slot).
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $sports,
                'venue' => ['name_ar' => 'استاد الأول بارك', 'name_en' => 'Al-Awwal Park'],
                'title_ar' => 'كلاسيكو العاصمة', 'title_en' => 'Capital Derby',
                'team_a_ar' => 'النصر', 'team_a_en' => 'Al Nassr',
                'team_b_ar' => 'الشباب', 'team_b_en' => 'Al Shabab',
                'poster' => 'images/events/event-nassr-shabab.jpg',
                'days' => 4, 'prices' => [50000, 30000, 18000, 9500], 'featured' => true, 'layout_key' => 'football_stadium',
                'derby' => true,
            ],
            // Top-selling grid (featured) ──────────────────────────────────────
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $sports,
                'venue' => ['name_ar' => 'ملعب المملكة أرينا', 'name_en' => 'Kingdom Arena'],
                'title_ar' => 'قمة الكرة السعودية', 'title_en' => 'Saudi Classic',
                'team_a_ar' => 'الهلال', 'team_a_en' => 'Al Hilal',
                'team_b_ar' => 'الأهلي', 'team_b_en' => 'Al Ahli',
                'poster' => 'images/events/event-hilal-ahli.jpg',
                'days' => 15, 'prices' => [60000, 40000, 28000, 17500], 'featured' => true,
                'derby' => true,
            ],
            [
                'country' => 'SA', 'city_en' => 'Jeddah', 'category' => $concerts,
                'venue' => ['name_ar' => 'مسرح عبادي الجوهر أرينا', 'name_en' => 'Abadi Al Johar Arena'],
                'title_ar' => 'ليلة صوت الأرض • طلال مداح', 'title_en' => 'Voice of the Earth • Talal Maddah',
                'description_ar' => 'أمسية طربية أصيلة تحيي روائع فنان العرب بمرافقة أوركسترا كاملة وإضاءة مسرحية فاخرة.',
                'description_en' => 'An authentic tarab evening reviving timeless classics with a full orchestra and luxurious staging.',
                'poster' => 'images/events/event-talal-maddah.jpg',
                'days' => 13, 'prices' => [90000, 60000, 35000, 18000], 'featured' => true,
            ],
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $family,
                'venue' => ['name_ar' => 'بوليفارد سيتي', 'name_en' => 'Boulevard City'],
                'title_ar' => 'تجارب بوليفارد وورلد', 'title_en' => 'Boulevard World Experiences',
                'description_ar' => 'عوالم ترفيهية عالمية ومناطق تفاعلية للعائلة بدخول فوري طوال أيام الأسبوع.',
                'description_en' => 'Global entertainment worlds and interactive family zones with instant entry all week long.',
                'poster' => 'images/events/event-boulevard.jpg',
                'days' => 6, 'prices' => [40000, 25000, 15000, 7500], 'featured' => true,
            ],
            [
                'country' => 'SA', 'city_en' => 'Jeddah', 'category' => $sports,
                'venue' => ['name_ar' => 'مدينة الملك عبدالله الرياضية (الجوهرة)', 'name_en' => 'King Abdullah Sports City'],
                'title_ar' => 'دوري روشن • الاتحاد والتعاون', 'title_en' => 'Roshn League • Ittihad vs Taawoun',
                'team_a_ar' => 'الاتحاد', 'team_a_en' => 'Al Ittihad',
                'team_b_ar' => 'التعاون', 'team_b_en' => 'Al Taawoun',
                'poster' => 'images/events/match-alawwal.jpg',
                'days' => 18, 'prices' => [40000, 24000, 14000, 6000], 'featured' => true,
            ],
            // League versus rows (sports, not all featured) ─────────────────────
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $sports,
                'venue' => ['name_ar' => 'استاد الأول بارك', 'name_en' => 'Al-Awwal Park'],
                'title_ar' => 'دوري روشن • النصر والاتفاق', 'title_en' => 'Roshn League • Nassr vs Ettifaq',
                'team_a_ar' => 'النصر', 'team_a_en' => 'Al Nassr',
                'team_b_ar' => 'الاتفاق', 'team_b_en' => 'Al Ettifaq',
                'days' => 23, 'prices' => [48000, 28000, 16000, 8500], 'featured' => false,
            ],
            // Local events near you (Riyadh / Diriyah) ──────────────────────────
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $theatre,
                'venue' => ['name_ar' => 'خشبة الكوميديا', 'name_en' => 'The Comedy Stage'],
                'title_ar' => 'ليلة الكوميديا الارتجالية بالرياض', 'title_en' => 'Riyadh Improv Comedy Night',
                'description_ar' => 'نخبة من ألمع نجوم الكوميديا السعودية والخليجية في ساعتين متواصلتين من الضحك والترفيه الحي.',
                'description_en' => 'A lineup of the brightest Saudi and Gulf comedy stars in two non-stop hours of live laughter.',
                'poster' => 'images/events/event-comedy.jpg',
                'days' => 3, 'prices' => [50000, 35000, 22000, 12000], 'featured' => false,
            ],
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $theatre,
                'venue' => ['name_ar' => 'مسرح بكر الشدي', 'name_en' => 'Bakr Al Shaddi Theater'],
                'title_ar' => 'مسرحية "تطبق الشروط والأحكام"', 'title_en' => 'Terms & Conditions Apply',
                'description_ar' => 'عرض مسرحي غنائي كوميدي يناسب كافة أفراد الأسرة بمشاركة كوكبة من نجوم المسرح العربي.',
                'description_en' => 'A musical comedy play for the whole family featuring a constellation of Arab theatre stars.',
                'poster' => 'images/events/event-theater.jpg',
                'days' => 8, 'prices' => [60000, 40000, 25000, 15000], 'featured' => false,
            ],
            [
                'country' => 'SA', 'city_en' => 'Diriyah', 'category' => $family,
                'venue' => ['name_ar' => 'مطل البجيري', 'name_en' => 'Bujairi Terrace'],
                'title_ar' => 'مهرجان النكهات العالمية بالدرعية', 'title_en' => 'Diriyah World Flavours Festival',
                'description_ar' => 'تذوق أطباق الطهاة العالميين مع جلسات تراثية وإطلالات ساحرة على وادي حنيفة.',
                'description_en' => 'Taste dishes from world-renowned chefs with heritage sessions and magical views over Wadi Hanifah.',
                'poster' => 'images/events/event-culinary.jpg',
                'days' => 5, 'prices' => [30000, 20000, 12000, 6500], 'featured' => false,
            ],
            // Past matches (shown with their final score in the "past" section; not sold).
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $sports,
                'venue' => ['name_ar' => 'ملعب المملكة أرينا', 'name_en' => 'Kingdom Arena'],
                'title_ar' => 'قمة الجولة • الهلال والاتحاد', 'title_en' => 'Matchday Classic • Hilal vs Ittihad',
                'team_a_ar' => 'الهلال', 'team_a_en' => 'Al Hilal',
                'team_b_ar' => 'الاتحاد', 'team_b_en' => 'Al Ittihad',
                'poster' => 'images/events/event-hilal-ahli.jpg',
                'days' => -7, 'prices' => [60000, 40000, 28000, 17500], 'featured' => false,
                'derby' => true, 'result' => [3, 1],
            ],
            [
                'country' => 'SA', 'city_en' => 'Jeddah', 'category' => $sports,
                'venue' => ['name_ar' => 'مدينة الملك عبدالله الرياضية (الجوهرة)', 'name_en' => 'King Abdullah Sports City'],
                'title_ar' => 'الأهلي والنصر', 'title_en' => 'Al Ahli vs Al Nassr',
                'team_a_ar' => 'الأهلي', 'team_a_en' => 'Al Ahli',
                'team_b_ar' => 'النصر', 'team_b_en' => 'Al Nassr',
                'poster' => 'images/events/event-nassr-shabab.jpg',
                'days' => -14, 'prices' => [50000, 30000, 18000, 9500], 'featured' => false,
                'result' => [1, 1],
            ],
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $sports,
                'venue' => ['name_ar' => 'استاد الأول بارك', 'name_en' => 'Al-Awwal Park'],
                'title_ar' => 'الشباب والفتح', 'title_en' => 'Al Shabab vs Al Fateh',
                'team_a_ar' => 'الشباب', 'team_a_en' => 'Al Shabab',
                'team_b_ar' => 'الفتح', 'team_b_en' => 'Al Fateh',
                'poster' => 'images/events/match-alawwal.jpg',
                'days' => -21, 'prices' => [48000, 28000, 16000, 8500], 'featured' => false,
                'result' => [2, 0],
            ],
            // Template demos: athletics track + tennis court (Level-2 layout templates).
            [
                'country' => 'SA', 'city_en' => 'Jeddah', 'category' => $sports,
                'venue' => ['name_ar' => 'مدينة الملك عبدالله الرياضية (الجوهرة)', 'name_en' => 'King Abdullah Sports City'],
                'title_ar' => 'ملتقى جدة لألعاب القوى', 'title_en' => 'Jeddah Athletics Meet',
                'days' => 21, 'prices' => [30000, 18000, 10000, 5000], 'featured' => false,
                'layout_key' => 'athletics_track',
            ],
            [
                'country' => 'SA', 'city_en' => 'Riyadh', 'category' => $sports,
                'venue' => ['name_ar' => 'مركز الرياض للتنس', 'name_en' => 'Riyadh Tennis Center'],
                'title_ar' => 'بطولة الرياض المفتوحة للتنس', 'title_en' => 'Riyadh Open Tennis',
                'days' => 25, 'prices' => [45000, 28000, 16000, 8000], 'featured' => false,
                'layout_key' => 'tennis_court',
            ],
            // UAE (AED, exp 2)
            [
                'country' => 'AE', 'city_en' => 'Dubai', 'category' => $concerts,
                'venue' => ['name_ar' => 'كوكا كولا أرينا', 'name_en' => 'Coca-Cola Arena'],
                'title_ar' => 'ليلة دبي الموسيقية', 'title_en' => 'Dubai Music Night',
                'days' => 28, 'prices' => [55000, 38000, 26000, 11000], 'featured' => true, 'layout_key' => 'arena_center',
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

            // Venue-default precedence demo: events here without their own layout_key
            // inherit the football stadium template.
            if ($data['venue']['name_en'] === 'Al-Awwal Park') {
                $venue->update(['default_layout_key' => 'football_stadium']);
            }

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
                    'description_ar' => $data['description_ar'] ?? null,
                    'description_en' => $data['description_en'] ?? null,
                    'poster_path' => $data['poster'] ?? null,
                    'team_a_ar' => $data['team_a_ar'] ?? null,
                    'team_a_en' => $data['team_a_en'] ?? null,
                    'team_b_ar' => $data['team_b_ar'] ?? null,
                    'team_b_en' => $data['team_b_en'] ?? null,
                    'starts_at' => Carbon::now()->addDays($data['days'])->setTime(20, 0),
                    'doors_open_at' => Carbon::now()->addDays($data['days'])->setTime(18, 30),
                    'status' => 'published',
                    'is_featured' => $data['featured'],
                    'is_derby' => $data['derby'] ?? false,
                    'result_a' => $data['result'][0] ?? null,
                    'result_b' => $data['result'][1] ?? null,
                    'layout_key' => $data['layout_key'] ?? null,
                ],
            );

            [$r1, $g, $b, $a] = $data['prices'];

            // Effective layout: own key, else the venue default (no map_svg/bowl then).
            $effectiveKey = $data['layout_key'] ?? $venue->fresh()->default_layout_key;
            if ($effectiveKey && TemplateRegistry::has($effectiveKey)) {
                // Instantiate the template's slots (codes single-sourced from the registry).
                // Tiered demo pricing: slots run premium -> cheapest across the 4 price tiers.
                $slots = TemplateRegistry::get($effectiveKey)->slots;
                $slotCount = count($slots);
                $tiers = [$r1, $g, $b, $a];
                $sectors = [];
                foreach ($slots as $i => $slot) {
                    $sectors[] = [
                        'code' => $slot['code'],
                        'name_ar' => __($slot['nameKey'], [], 'ar'),
                        'name_en' => __($slot['nameKey'], [], 'en'),
                        'color' => $slot['color'],
                        'base_price_minor' => $tiers[min(3, intdiv($i * 4, $slotCount))],
                        'shape' => null,
                    ];
                }
            } else {
                $sectors = $sectorTemplate($r1, $g, $b, $a);
                $count = count($sectors);
                foreach ($sectors as $i => &$sector) {
                    $sector['shape'] = EventSector::bowlShape($i, $count);
                }
                unset($sector);
            }

            foreach ($sectors as $i => $sector) {
                $created = EventSector::updateOrCreate(
                    ['event_id' => $event->id, 'code' => $sector['code']],
                    $sector + [
                        'capacity' => 500,
                        'sort_order' => $i,
                    ],
                );

                // Past events are shown with their final score, not sold — no listings.
                $isUpcoming = $data['days'] > 0;

                // Demo accepted listings on the event's first two actual sectors (works for any layout).
                if ($isUpcoming && $seller && $i < 2) {
                    Listing::updateOrCreate(
                        [
                            'event_id' => $event->id,
                            'event_sector_id' => $created->id,
                            'seller_id' => $seller->id,
                        ],
                        [
                            'quantity' => $i === 0 ? 2 : 1,
                            'is_adjacent' => $i === 0,
                            'price_minor' => (int) round($sector['base_price_minor'] * 1.1),
                            'currency' => $country->currency_code,
                            'status' => Listing::STATUS_ACCEPTED,
                            'reviewed_at' => now(),
                        ],
                    );
                }

                // Deepen featured events into a full marketplace: a realistic spread
                // of extra sellers, quantities and prices — some below face value
                // (honest savings), some above. Sector codes stay single-source.
                if ($isUpcoming && $data['featured']) {
                    foreach ($extraSellers as $si => $extra) {
                        $factor = $si === 0 ? 0.95 : 1.05; // below / above face value
                        $qty = (($i + $si) % 3) + 1;       // 1..3 tickets
                        Listing::updateOrCreate(
                            [
                                'event_id' => $event->id,
                                'event_sector_id' => $created->id,
                                'seller_id' => $extra->id,
                            ],
                            [
                                'quantity' => $qty,
                                'is_adjacent' => $qty > 1 && $i % 2 === 0,
                                'price_minor' => (int) round($sector['base_price_minor'] * $factor),
                                'currency' => $country->currency_code,
                                'status' => Listing::STATUS_ACCEPTED,
                                'reviewed_at' => now(),
                                'seat_info_ar' => 'بلوك '.(100 + $i).' • الصف '.($i + 2),
                                'seat_info_en' => 'Block '.(100 + $i).' • Row '.($i + 2),
                            ],
                        );
                    }
                }
            }
        }
    }
}
