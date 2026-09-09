<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('nama_lengkap');
            $table->string('gelar')->nullable();
            $table->string('tempat_lahir');
            $table->date('tanggal_lahir');
            $table->string('pendidikan_terakhir');
            $table->foreignId('jenjang_pendidikan_id')->nullable()->constrained('jenjang_pendidikan')->restrictOnDelete();
            $table->string('pangkat');
            $table->string('golongan', 30);
            $table->foreignId('pangkat_golongan_id')->nullable()->constrained('pangkat_golongan')->restrictOnDelete();
            $table->string('nomor_sk_pangkat');
            $table->date('tanggal_sk_pangkat');
            $table->date('tmt_pangkat');
            $table->string('penandatangan_sk_pangkat');
            $table->string('jabatan');
            $table->boolean('menduduki_jabatan')->default(false);
            $table->date('tmt_jabatan')->nullable();
            $table->string('eselon', 50)->nullable();
            $table->foreignId('eselon_id')->nullable()->constrained('eselon')->restrictOnDelete();
            $table->string('jenis_asal', 20)->index();
            $table->foreignId('instansi_id')->nullable()->constrained('instansi')->restrictOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->restrictOnDelete();
            $table->string('nama_instansi_luar')->nullable();
            $table->string('nama_unit_kerja_luar')->nullable();
            $table->string('nomor_whatsapp', 25);
            $table->boolean('pegawai_baru_mutasi')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_peserta');
    }
};
