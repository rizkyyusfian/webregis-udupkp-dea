<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('full_name');
            $table->string('title')->nullable();
            $table->string('birth_place');
            $table->date('birth_date');
            $table->string('last_education');
            $table->string('rank');
            $table->string('grade', 30);
            $table->string('rank_decree_number');
            $table->date('rank_decree_date');
            $table->date('rank_tmt');
            $table->string('rank_decree_signatory');
            $table->string('position');
            $table->boolean('holds_position')->default(false);
            $table->date('position_tmt')->nullable();
            $table->string('echelon', 50)->nullable();
            $table->string('origin_type', 20)->index();
            $table->foreignId('institution_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('work_unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('outside_institution_name')->nullable();
            $table->string('outside_work_unit_name')->nullable();
            $table->string('whatsapp', 25);
            $table->boolean('is_newly_transferred')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participant_profiles');
    }
};
