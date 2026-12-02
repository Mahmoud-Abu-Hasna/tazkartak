<?php

use App\Support\SeatMap\LayoutBackfill;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        LayoutBackfill::run();
    }

    public function down(): void
    {
        // Data backfill is intentionally not reversed.
    }
};
