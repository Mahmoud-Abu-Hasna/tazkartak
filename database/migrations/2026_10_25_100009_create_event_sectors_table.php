<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Single source of truth for seat/sector codes (R1, G1, G2, B1, B2, A…).
        // The venue map, filter list, and listings list all read codes from here.
        Schema::create('event_sectors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('code', 16);                 // R1, G1, G2, B1, B2, A
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('color', 9)->nullable();      // map fill color, e.g. #FF6B00
            $table->unsignedBigInteger('base_price_minor')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['event_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_sectors');
    }
};
