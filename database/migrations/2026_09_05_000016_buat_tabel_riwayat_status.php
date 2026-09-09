<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->constrained('pendaftaran')->restrictOnDelete();
            $table->string('status_asal', 32);
            $table->string('status_tujuan', 32);
            $table->foreignId('pelaku_id')->constrained('users')->restrictOnDelete();
            $table->text('alasan')->nullable();
            $table->dateTime('diubah_pada');
            $table->timestamps();

            $table->index(['pendaftaran_id', 'diubah_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status');
    }
};
