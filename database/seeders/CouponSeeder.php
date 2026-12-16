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
            // Flat 30 AED off — country-scoped currency (won't apply to a SAR/KWD order).
            ['code' => 'UAE30', 'type' => Coupon::TYPE_FIXED, 'value' => 3000, 'currency' => 'AED', 'min_subtotal_minor' => 15000],
            // Expired launch promo (edge state: past expiry).
            ['code' => 'LAUNCH20', 'type' => Coupon::TYPE_PERCENT, 'value' => 20,
                'expires_at' => now()->subWeek(), 'is_active' => true],
            // Used-up limited promo (edge state: redeemed_count hit max_redemptions).
            ['code' => 'FIRST100', 'type' => Coupon::TYPE_PERCENT, 'value' => 25,
                'max_redemptions' => 100, 'redeemed_count' => 100, 'is_active' => true],
            // Scheduled, not yet started (edge state: future start).
            ['code' => 'NATIONALDAY', 'type' => Coupon::TYPE_PERCENT, 'value' => 30,
                'starts_at' => now()->addWeeks(2), 'expires_at' => now()->addWeeks(3)],
            // Manually disabled coupon (edge state: inactive).
            ['code' => 'OLDPROMO', 'type' => Coupon::TYPE_PERCENT, 'value' => 10, 'is_active' => false],
        ];

        foreach ($coupons as $c) {
            // redeemed_count is derived by ShowcaseSeeder for live coupons; only the
            // used-up demo sets it explicitly here.
            $redeemed = $c['redeemed_count'] ?? null;
            unset($c['redeemed_count']);

            $coupon = Coupon::updateOrCreate(
                ['code' => $c['code']],
                $c + ['is_active' => $c['is_active'] ?? true],
            );

            if ($redeemed !== null) {
                $coupon->forceFill(['redeemed_count' => $redeemed])->save();
            }
        }
    }
}
