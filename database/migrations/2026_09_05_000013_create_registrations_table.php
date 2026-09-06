<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('period_id')->constrained('registration_periods')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('exam_categories')->restrictOnDelete();
            $table->foreignId('upkp_level_id')->nullable()->constrained('upkp_levels')->restrictOnDelete();
            $table->string('status', 32)->default('draft')->index();
            $table->string('active_slot', 16)->nullable();
            $table->string('code', 32)->nullable()->unique();
            $table->unsignedInteger('code_sequence')->nullable();
            $table->json('draft_data')->nullable();
            $table->boolean('outside_warning_confirmed')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['participant_id', 'period_id', 'active_slot'], 'registration_active_period_unique');
            $table->unique(['period_id', 'category_id', 'code_sequence'], 'registration_code_sequence_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
