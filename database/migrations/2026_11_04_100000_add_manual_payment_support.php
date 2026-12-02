<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Offline methods (bank transfer / WhatsApp) are confirmed by an admin, not a gateway.
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->boolean('is_manual')->default(false)->after('is_active');
        });

        // Per-country details for a manual method (bank account, WhatsApp number, instructions).
        Schema::table('country_payment_method', function (Blueprint $table) {
            $table->json('config')->nullable()->after('sort_order');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method_code')->nullable()->after('currency'); // the method the buyer chose
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_path')->nullable()->after('raw_response'); // private disk, never public
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $t) => $t->dropColumn('proof_path'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('payment_method_code'));
        Schema::table('country_payment_method', fn (Blueprint $t) => $t->dropColumn('config'));
        Schema::table('payment_methods', fn (Blueprint $t) => $t->dropColumn('is_manual'));
    }
};
