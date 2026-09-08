<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->boolean('degree_matches_position')->nullable()->after('outside_warning_confirmed');
            $table->json('eligibility_result')->nullable()->after('degree_matches_position');
            $table->timestamp('eligibility_checked_at')->nullable()->after('eligibility_result');
            $table->string('eligibility_fingerprint', 64)->nullable()->after('eligibility_checked_at');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropColumn(['degree_matches_position', 'eligibility_result', 'eligibility_checked_at', 'eligibility_fingerprint']);
        });
    }
};
