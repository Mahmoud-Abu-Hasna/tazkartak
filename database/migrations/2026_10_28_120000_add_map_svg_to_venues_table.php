<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            // Optional per-venue floorplan SVG (Option B). Each clickable area carries
            // data-sector="CODE"; codes must match the event's event_sectors (single source).
            // Null → the event map falls back to the generated stadium-bowl geometry.
            $table->text('map_svg')->nullable()->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            $table->dropColumn('map_svg');
        });
    }
};
