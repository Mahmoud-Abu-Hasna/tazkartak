<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Highlight a marquee derby / classico fixture (drives the quick-filter chip).
            $table->boolean('is_derby')->default(false)->after('is_featured');
            // Final score for a played sports match (null until the event has ended).
            $table->unsignedTinyInteger('result_a')->nullable()->after('is_derby');
            $table->unsignedTinyInteger('result_b')->nullable()->after('result_a');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['is_derby', 'result_a', 'result_b']);
        });
    }
};
