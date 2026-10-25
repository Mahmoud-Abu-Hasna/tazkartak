<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Escrow/payout ledger. Every money movement is a row here, written atomically
        // (same DB transaction) with the order-state change it corresponds to.
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // seller/buyer
            // escrow_hold | payout | penalty | refund | fee
            $table->string('type');
            $table->bigInteger('amount_minor');   // signed: +credit to platform/seller, -debit
            $table->char('currency', 3);
            // pending | available | released | void
            $table->string('status')->default('pending');
            $table->dateTime('available_at')->nullable();  // when a hold becomes payable (48 business hrs)
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'type']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
