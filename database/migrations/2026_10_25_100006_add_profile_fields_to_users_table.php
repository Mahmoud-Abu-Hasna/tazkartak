<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_buyer')->default(true)->after('email');
            $table->boolean('is_seller')->default(false)->after('is_buyer');
            $table->boolean('is_admin')->default(false)->after('is_seller');
            $table->string('phone', 32)->nullable()->unique()->after('is_admin');
            $table->char('locale', 2)->default('ar')->after('phone');
            $table->string('status')->default('active')->after('locale'); // active|blocked|pending
            $table->foreignId('country_id')->nullable()->after('status')->constrained()->nullOnDelete();
            $table->foreignId('city_id')->nullable()->after('country_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('country_id');
            $table->dropConstrainedForeignId('city_id');
            $table->dropColumn(['is_buyer', 'is_seller', 'is_admin', 'phone', 'locale', 'status']);
        });
    }
};
