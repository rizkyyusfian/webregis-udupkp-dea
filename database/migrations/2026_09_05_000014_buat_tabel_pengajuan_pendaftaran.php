<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->constrained('pendaftaran')->restrictOnDelete();
            $table->unsignedSmallInteger('urutan');
            $table->char('kunci_idempotensi', 64)->unique();
            $table->json('snapshot_profil');
            $table->json('snapshot_pendaftaran');
            $table->json('snapshot_persyaratan');
            $table->string('versi_pernyataan', 64);
            $table->dateTime('pernyataan_disetujui_pada');
            $table->dateTime('dikirim_pada');
            $table->foreignId('dikirim_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['pendaftaran_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_pendaftaran');
    }
};
