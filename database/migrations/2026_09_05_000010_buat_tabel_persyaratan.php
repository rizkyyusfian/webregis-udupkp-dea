<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persyaratan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 64);
            $table->unsignedSmallInteger('versi')->default(1);
            $table->string('kode_aktif', 64)->nullable()->unique();
            $table->string('nama');
            $table->text('petunjuk')->nullable();
            $table->json('ekstensi_diizinkan');
            $table->json('tipe_mime_diizinkan');
            $table->unsignedSmallInteger('ukuran_maksimal_kb')->default(2048);
            $table->boolean('aktif')->default(true)->index();
            $table->foreignId('persyaratan_sebelumnya_id')->nullable()->constrained('persyaratan')->nullOnDelete();
            $table->timestamp('dinonaktifkan_pada')->nullable();
            $table->foreignId('dinonaktifkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kode', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persyaratan');
    }
};
