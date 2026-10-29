<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            // 10% off any order.
            ['code' => 'WELCOME10', 'type' => Coupon::TYPE_PERCENT, 'value' => 10],
            // 15% off orders of at least 300 (minor units, SAR exp 2).
            ['code' => 'FANS15', 'type' => Coupon::TYPE_PERCENT, 'value' => 15, 'min_subtotal_minor' => 30000],
            // Flat 50 SAR off orders of at least 200 SAR.
            ['code' => 'TAZ50', 'type' => Coupon::TYPE_FIXED, 'value' => 5000, 'currency' => 'SAR', 'min_subtotal_minor' => 20000],
        ];

        foreach ($coupons as $c) {
            Coupon::updateOrCreate(['code' => $c['code']], $c + ['is_active' => true]);
        }
    }
}
