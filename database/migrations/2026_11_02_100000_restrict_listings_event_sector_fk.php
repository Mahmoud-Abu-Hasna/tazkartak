<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropForeign(['event_sector_id']);
            $table->foreign('event_sector_id')->references('id')->on('event_sectors')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropForeign(['event_sector_id']);
            $table->foreign('event_sector_id')->references('id')->on('event_sectors')->cascadeOnDelete();
        });
    }
};
