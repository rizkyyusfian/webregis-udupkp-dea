<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('period_requirement_id')->constrained('period_requirements')->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('latest_slot', 64)->nullable()->unique();
            $table->boolean('is_latest')->default(true)->index();
            $table->string('disk', 32)->default('private');
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('extension', 16);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->char('checksum_sha256', 64);
            $table->timestamps();

            $table->unique(['owner_id', 'period_requirement_id', 'version'], 'document_upload_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_uploads');
    }
};
