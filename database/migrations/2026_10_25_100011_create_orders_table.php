<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->char('currency', 3);
            $table->unsignedBigInteger('subtotal_minor')->default(0);
            $table->unsignedBigInteger('vat_minor')->default(0);
            $table->unsignedBigInteger('service_fee_minor')->default(0);
            $table->unsignedBigInteger('total_minor')->default(0);
            // pending | paid | attended | released | cancelled | refunded
            $table->string('status')->default('pending');
            $table->dateTime('reserved_until')->nullable();        // checkout countdown
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('attended_confirmed_at')->nullable();
            $table->dateTime('payout_released_at')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
