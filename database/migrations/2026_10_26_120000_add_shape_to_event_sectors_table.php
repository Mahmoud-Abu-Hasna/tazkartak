<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_sectors', function (Blueprint $table) {
            // Normalised 0–400 × 0–300 polygon geometry for the interactive venue map.
            // Null = fall back to the schematic tier layout. (Option B later moves this
            // to a per-venue SVG floorplan; the sector CODE stays the single source.)
            $table->json('shape')->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('event_sectors', function (Blueprint $table) {
            $table->dropColumn('shape');
        });
    }
};
