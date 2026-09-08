<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participant_profiles', function (Blueprint $table): void {
            $table->foreignId('education_level_id')->nullable()->after('last_education')->constrained()->restrictOnDelete();
            $table->foreignId('rank_grade_id')->nullable()->after('grade')->constrained()->restrictOnDelete();
            $table->foreignId('echelon_id')->nullable()->after('echelon')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('participant_profiles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('echelon_id');
            $table->dropConstrainedForeignId('rank_grade_id');
            $table->dropConstrainedForeignId('education_level_id');
        });
    }
};
