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
                $method + ['is_active' => true, 'is_manual' => false, 'sort_order' => $i],
            );
        }

        // Offline methods confirmed by an admin (details live per country on the pivot `config`).
        $manual = [
            ['code' => 'bank_transfer', 'name_ar' => 'تحويل بنكي', 'name_en' => 'Bank transfer'],
            ['code' => 'whatsapp', 'name_ar' => 'واتساب', 'name_en' => 'WhatsApp'],
        ];

        foreach ($manual as $j => $method) {
            PaymentMethod::updateOrCreate(
                ['code' => $method['code']],
                $method + ['is_active' => true, 'is_manual' => true, 'sort_order' => count($methods) + $j],
            );
        }
    }
}
