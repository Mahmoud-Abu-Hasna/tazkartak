<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            // The sender, when a signed-in user submitted the form (guests allowed).
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // The country context the message was sent from (never hardcoded).
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            // Subject is one of the validated keys from pages.contact.subjects.
            $table->string('subject');
            $table->text('message');
            // Human-facing support reference shown back to the sender (TK-…).
            $table->string('reference')->unique();
            // A live-gate problem jumps the queue.
            $table->boolean('is_high_priority')->default(false);
            // Workflow state for staff triage.
            $table->string('status')->default('new');
            // Locale the form was submitted in, for a correct reply.
            $table->string('locale', 5)->nullable();
            $table->timestamps();

            $table->index(['status', 'is_high_priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
