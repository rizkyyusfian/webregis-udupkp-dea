<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('periode_id')->constrained('periode_pendaftaran')->restrictOnDelete();
            $table->foreignId('kategori_id')->constrained('kategori_ujian')->restrictOnDelete();
            $table->foreignId('jenjang_upkp_id')->nullable()->constrained('jenjang_upkp')->restrictOnDelete();
            $table->string('status', 32)->default('draft')->index();
            $table->string('slot_aktif', 16)->nullable();
            $table->string('kode', 32)->nullable()->unique();
            $table->unsignedInteger('urutan_kode')->nullable();
            $table->json('data_draf')->nullable();
            $table->boolean('konfirmasi_peringatan_luar')->default(false);
            $table->boolean('pendidikan_sesuai_jabatan')->nullable();
            $table->json('hasil_kelayakan')->nullable();
            $table->timestamp('kelayakan_diperiksa_pada')->nullable();
            $table->string('sidik_kelayakan', 64)->nullable();
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamps();

            $table->unique(['peserta_id', 'periode_id', 'slot_aktif'], 'pendaftaran_aktif_periode_unik');
            $table->unique(['periode_id', 'kategori_id', 'urutan_kode'], 'urutan_kode_pendaftaran_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran');
    }
};
