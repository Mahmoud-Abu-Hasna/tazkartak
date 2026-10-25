<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            // Denormalized for fast per-country filtering via CountryContext.
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('title_ar');
            $table->string('title_en');
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            // For sports matches: "Team A ضد Team B" (never an × symbol).
            $table->string('team_a_ar')->nullable();
            $table->string('team_a_en')->nullable();
            $table->string('team_b_ar')->nullable();
            $table->string('team_b_en')->nullable();
            $table->string('poster_path')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('doors_open_at')->nullable();
            $table->string('status')->default('published'); // draft|published|past|cancelled
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->index(['country_id', 'starts_at']);
            $table->index(['event_category_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
