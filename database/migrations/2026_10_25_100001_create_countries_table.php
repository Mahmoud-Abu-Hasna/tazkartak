<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->char('code', 2)->unique();            // ISO-3166 alpha-2: SA, AE, KW
            $table->string('name_ar');
            $table->string('name_en');
            $table->char('currency_code', 3);             // SAR, AED, KWD
            $table->unsignedTinyInteger('currency_exponent')->default(2); // minor-unit digits
            $table->unsignedSmallInteger('vat_bps')->default(0);          // VAT in basis points
            $table->char('default_locale', 2)->default('ar');
            $table->string('dial_code', 8)->nullable();   // +966
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
