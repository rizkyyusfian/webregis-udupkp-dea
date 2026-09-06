<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_submission_id')->constrained('registration_submissions')->restrictOnDelete();
            $table->string('requirement_snapshot_key', 128);
            $table->foreignId('document_upload_id')->nullable()->constrained('document_uploads')->restrictOnDelete();
            $table->string('result', 32);
            $table->text('note')->nullable();
            $table->foreignId('administrator_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('verified_at');
            $table->timestamps();

            $table->unique(['registration_submission_id', 'requirement_snapshot_key'], 'verification_submission_requirement_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_items');
    }
};
