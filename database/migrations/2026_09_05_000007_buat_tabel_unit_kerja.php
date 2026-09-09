<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_kerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instansi_id')->constrained('instansi')->restrictOnDelete();
            $table->string('nama');
            $table->boolean('aktif')->default(true)->index();
            $table->timestamp('dinonaktifkan_pada')->nullable();
            $table->foreignId('dinonaktifkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['instansi_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_kerja');
    }
};
