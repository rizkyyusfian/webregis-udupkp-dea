<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unggahan_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemilik_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('persyaratan_periode_id')->constrained('persyaratan_periode')->restrictOnDelete();
            $table->unsignedSmallInteger('versi');
            $table->string('slot_terbaru', 64)->nullable()->unique();
            $table->boolean('terbaru')->default(true)->index();
            $table->string('media_penyimpanan', 32)->default('private');
            $table->string('jalur')->unique();
            $table->string('nama_asli');
            $table->string('ekstensi', 16);
            $table->string('tipe_mime', 100);
            $table->unsignedBigInteger('ukuran_bita');
            $table->unsignedInteger('lebar')->nullable();
            $table->unsignedInteger('tinggi')->nullable();
            $table->char('hash_sha256', 64);
            $table->timestamps();

            $table->unique(['pemilik_id', 'persyaratan_periode_id', 'versi'], 'versi_unggahan_dokumen_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unggahan_dokumen');
    }
};
