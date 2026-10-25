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

        User::updateOrCreate(['email' => 'admin@tazkartak.test'], $base + [
            'name' => 'Admin', 'is_admin' => true, 'is_buyer' => false, 'is_seller' => false,
        ]);

        User::updateOrCreate(['email' => 'seller@tazkartak.test'], $base + [
            'name' => 'بائع تجريبي', 'is_seller' => true, 'is_buyer' => true,
        ]);

        User::updateOrCreate(['email' => 'buyer@tazkartak.test'], $base + [
            'name' => 'مشتري تجريبي', 'is_buyer' => true,
        ]);

        // Events/sectors/listings (needs the seller to exist).
        $this->call([
            CatalogSeeder::class,
        ]);
    }
}
