<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            // percent (value = 1..100) | fixed (value = minor units in `currency`)
            $table->string('type')->default('percent');
            $table->unsignedInteger('value');
            // Required for fixed coupons; must match the order currency.
            $table->char('currency', 3)->nullable();
            // Minimum ticket subtotal (minor units) for the coupon to apply.
            $table->unsignedBigInteger('min_subtotal_minor')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->unsignedInteger('max_redemptions')->nullable(); // null = unlimited
            $table->unsignedInteger('redeemed_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('coupon_code')->nullable()->after('currency');
            $table->unsignedBigInteger('discount_minor')->default(0)->after('subtotal_minor');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['coupon_code', 'discount_minor']);
        });
        Schema::dropIfExists('coupons');
    }
};
