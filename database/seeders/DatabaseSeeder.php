<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Countries/cities/payment methods first.
        $this->call([
            PaymentMethodSeeder::class,
            CountrySeeder::class,
            RolesPermissionsSeeder::class,
        ]);

        $saudi = Country::where('code', 'SA')->first();
        $riyadh = City::where('country_id', $saudi?->id)->where('name_en', 'Riyadh')->first();

        $base = [
            'password' => Hash::make('password'),
            'locale' => 'ar',
            'status' => 'active',
            'country_id' => $saudi?->id,
            'city_id' => $riyadh?->id,
            'email_verified_at' => now(),
        ];

        $admin = User::updateOrCreate(['email' => 'admin@tazkartak.test'], $base + [
            'name' => 'Admin', 'is_admin' => true, 'is_buyer' => false, 'is_seller' => false,
        ]);
        if (! $admin->hasRole('super_admin')) {
            $admin->assignRole('super_admin');
        }

        User::updateOrCreate(['email' => 'seller@tazkartak.test'], $base + [
            'name' => 'بائع تجريبي', 'is_seller' => true, 'is_buyer' => true,
        ]);

        // Extra demo sellers so the ticket marketplace reads full on busy events.
        User::updateOrCreate(['email' => 'seller2@tazkartak.test'], $base + [
            'name' => 'عبدالله الراجحي', 'is_seller' => true, 'is_buyer' => true,
        ]);
        User::updateOrCreate(['email' => 'seller3@tazkartak.test'], $base + [
            'name' => 'سارة القحطاني', 'is_seller' => true, 'is_buyer' => true,
        ]);

        User::updateOrCreate(['email' => 'buyer@tazkartak.test'], $base + [
            'name' => 'مشتري تجريبي', 'is_buyer' => true,
        ]);

        // Events/sectors/listings (needs the seller to exist).
        $this->call([
            CatalogSeeder::class,
            CouponSeeder::class,
        ]);

        // Rich client-showcase data (orders, escrow, disputes, messages, more users).
        // Self-resetting, so it runs last and re-seeding never conflicts.
        $this->call(ShowcaseSeeder::class);
    }
}
