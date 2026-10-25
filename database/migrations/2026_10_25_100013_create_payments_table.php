<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('gateway')->default('myfatoorah');
            $table->string('gateway_reference')->nullable()->index();
            $table->string('method_code')->nullable();      // mada, visa_mastercard, …
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            // initiated | paid | failed | refunded
            $table->string('status')->default('initiated');
            $table->json('raw_response')->nullable();         // verified gateway payload
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
