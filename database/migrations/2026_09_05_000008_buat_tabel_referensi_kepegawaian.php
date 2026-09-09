<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pangkat_golongan', function (Blueprint $table): void {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama')->unique();
            $table->string('golongan', 30)->unique();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true)->index();
            $table->timestamp('dinonaktifkan_pada')->nullable();
            $table->foreignId('dinonaktifkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('eselon', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('golongan_minimum', 30);
            $table->string('golongan_maksimum', 30);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true)->index();
            $table->timestamp('dinonaktifkan_pada')->nullable();
            $table->foreignId('dinonaktifkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('jenjang_pendidikan', function (Blueprint $table): void {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama')->unique();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true)->index();
            $table->timestamp('dinonaktifkan_pada')->nullable();
            $table->foreignId('dinonaktifkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenjang_pendidikan');
        Schema::dropIfExists('eselon');
        Schema::dropIfExists('pangkat_golongan');
    }
};
