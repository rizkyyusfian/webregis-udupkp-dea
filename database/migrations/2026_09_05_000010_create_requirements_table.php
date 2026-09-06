<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requirements', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64);
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('active_code', 64)->nullable()->unique();
            $table->string('name');
            $table->text('instructions')->nullable();
            $table->json('accepted_extensions');
            $table->json('accepted_mime_types');
            $table->unsignedSmallInteger('max_size_kb')->default(2048);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('supersedes_id')->nullable()->constrained('requirements')->nullOnDelete();
            $table->timestamp('deactivated_at')->nullable();
            $table->foreignId('deactivated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['code', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requirements');
    }
};
