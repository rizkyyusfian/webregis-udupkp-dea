<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persyaratan_periode', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode_pendaftaran')->restrictOnDelete();
            $table->foreignId('kategori_id')->nullable()->constrained('kategori_ujian')->restrictOnDelete();
            $table->foreignId('jenjang_upkp_id')->nullable()->constrained('jenjang_upkp')->restrictOnDelete();
            $table->foreignId('persyaratan_id')->constrained('persyaratan')->restrictOnDelete();
            $table->string('kondisi', 32)->default('always');
            $table->boolean('wajib')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true)->index();
            $table->timestamp('dinonaktifkan_pada')->nullable();
            $table->foreignId('dinonaktifkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['periode_id', 'kategori_id', 'jenjang_upkp_id', 'aktif'], 'resolusi_persyaratan_periode_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persyaratan_periode');
    }
};
