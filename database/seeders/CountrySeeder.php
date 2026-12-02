<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $methods = PaymentMethod::pluck('id', 'code');

        $countries = [
            [
                'code' => 'SA', 'name_ar' => 'السعودية', 'name_en' => 'Saudi Arabia',
                'currency_code' => 'SAR', 'currency_exponent' => 2, 'vat_bps' => 1500,
                'default_locale' => 'ar', 'dial_code' => '+966', 'sort_order' => 1,
                'cities' => [
                    ['name_ar' => 'الرياض', 'name_en' => 'Riyadh'],
                    ['name_ar' => 'جدة', 'name_en' => 'Jeddah'],
                    ['name_ar' => 'الدمام', 'name_en' => 'Dammam'],
                    ['name_ar' => 'الدرعية', 'name_en' => 'Diriyah'],
                ],
                'methods' => ['mada', 'visa_mastercard', 'apple_pay', 'tabby', 'tamara'],
            ],
            [
                'code' => 'AE', 'name_ar' => 'الإمارات', 'name_en' => 'United Arab Emirates',
                'currency_code' => 'AED', 'currency_exponent' => 2, 'vat_bps' => 500,
                'default_locale' => 'ar', 'dial_code' => '+971', 'sort_order' => 2,
                'cities' => [
                    ['name_ar' => 'دبي', 'name_en' => 'Dubai'],
                    ['name_ar' => 'أبوظبي', 'name_en' => 'Abu Dhabi'],
                    ['name_ar' => 'الشارقة', 'name_en' => 'Sharjah'],
                ],
                'methods' => ['visa_mastercard', 'apple_pay', 'tabby', 'tamara'],
            ],
            [
                'code' => 'KW', 'name_ar' => 'الكويت', 'name_en' => 'Kuwait',
                'currency_code' => 'KWD', 'currency_exponent' => 3, 'vat_bps' => 0,
                'default_locale' => 'ar', 'dial_code' => '+965', 'sort_order' => 3,
                'cities' => [
                    ['name_ar' => 'مدينة الكويت', 'name_en' => 'Kuwait City'],
                    ['name_ar' => 'حولي', 'name_en' => 'Hawalli'],
                ],
                'methods' => ['knet', 'visa_mastercard', 'apple_pay'],
            ],
        ];

        foreach ($countries as $data) {
            $cities = $data['cities'];
            $methodCodes = $data['methods'];
            unset($data['cities'], $data['methods']);

            $country = Country::updateOrCreate(
                ['code' => $data['code']],
                $data + ['is_active' => true],
            );

            foreach ($cities as $i => $city) {
                City::updateOrCreate(
                    ['country_id' => $country->id, 'name_en' => $city['name_en']],
                    $city + ['is_active' => true, 'sort_order' => $i],
                );
            }

            $pivot = [];
            foreach ($methodCodes as $i => $code) {
                if (isset($methods[$code])) {
                    $pivot[$methods[$code]] = ['is_active' => true, 'sort_order' => $i];
                }
            }
            // Never detach: admin-attached manual methods (bank_transfer/whatsapp) and their config must survive a re-seed.
            $country->paymentMethods()->syncWithoutDetaching($pivot);
        }
    }
}
