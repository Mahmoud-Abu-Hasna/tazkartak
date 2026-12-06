<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buyer "report a problem" flags live on the order (no new status, so the escrow state
     * machine is untouched). Open issue = issue_reported_at set AND issue_resolved_at null.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('issue_reported_at')->nullable();
            $table->text('issue_note')->nullable();
            $table->timestamp('issue_resolved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['issue_reported_at', 'issue_note', 'issue_resolved_at']);
        });
    }
};
