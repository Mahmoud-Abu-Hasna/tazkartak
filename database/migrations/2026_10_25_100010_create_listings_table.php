<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_sector_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->boolean('is_adjacent')->default(false); // adjacent seats sold as one listing
            $table->unsignedBigInteger('price_minor');       // per-ticket price, minor units
            $table->char('currency', 3);
            $table->string('seat_info_ar')->nullable();
            $table->string('seat_info_en')->nullable();
            $table->string('pdf_path')->nullable();          // stored on the PRIVATE disk
            // pending_review | accepted | rejected | sold | withdrawn
            $table->string('status')->default('pending_review');
            $table->string('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
            $table->index(['seller_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
