<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['code' => 'mada', 'name_ar' => 'مدى', 'name_en' => 'mada'],
            ['code' => 'visa_mastercard', 'name_ar' => 'فيزا / ماستركارد', 'name_en' => 'Visa / Mastercard'],
            ['code' => 'apple_pay', 'name_ar' => 'Apple Pay', 'name_en' => 'Apple Pay'],
            ['code' => 'tabby', 'name_ar' => 'تابي', 'name_en' => 'tabby'],
            ['code' => 'tamara', 'name_ar' => 'تمارا', 'name_en' => 'tamara'],
            ['code' => 'knet', 'name_ar' => 'كي نت', 'name_en' => 'KNET'],
        ];

        foreach ($methods as $i => $method) {
            PaymentMethod::updateOrCreate(
                ['code' => $method['code']],
                $method + ['is_active' => true, 'sort_order' => $i],
            );
        }
    }
}
