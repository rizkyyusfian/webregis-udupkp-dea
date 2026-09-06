<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('period_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('registration_periods')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('exam_categories')->restrictOnDelete();
            $table->foreignId('upkp_level_id')->nullable()->constrained('upkp_levels')->restrictOnDelete();
            $table->foreignId('requirement_id')->constrained('requirements')->restrictOnDelete();
            $table->string('condition', 32)->default('always');
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('deactivated_at')->nullable();
            $table->foreignId('deactivated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['period_id', 'category_id', 'upkp_level_id', 'is_active'], 'period_requirement_resolution_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('period_requirements');
    }
};
