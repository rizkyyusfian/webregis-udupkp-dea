<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->restrictOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->char('idempotency_key', 64)->unique();
            $table->json('profile_snapshot');
            $table->json('application_snapshot');
            $table->json('requirement_snapshot');
            $table->string('declaration_version', 64);
            $table->dateTime('declaration_accepted_at');
            $table->dateTime('submitted_at');
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['registration_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_submissions');
    }
};
