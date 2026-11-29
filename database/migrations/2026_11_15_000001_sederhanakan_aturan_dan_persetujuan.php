<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persyaratan_periode', function (Blueprint $table): void {
            $table->string('kode', 64)->default('');
            $table->unsignedSmallInteger('versi')->default(1);
            $table->string('nama')->default('');
            $table->text('petunjuk')->nullable();
            $table->json('ekstensi_diizinkan')->nullable();
            $table->json('tipe_mime_diizinkan')->nullable();
            $table->unsignedSmallInteger('ukuran_maksimal_kb')->default(2048);
        });

        DB::table('persyaratan_periode as aturan')
            ->join('persyaratan as dokumen', 'dokumen.id', '=', 'aturan.persyaratan_id')
            ->select('aturan.id', 'aturan.aktif as aturan_aktif', 'dokumen.aktif as dokumen_aktif',
                'dokumen.kode', 'dokumen.versi', 'dokumen.nama', 'dokumen.petunjuk',
                'dokumen.ekstensi_diizinkan', 'dokumen.tipe_mime_diizinkan', 'dokumen.ukuran_maksimal_kb')
            ->chunkById(250, function ($rows): void {
                foreach ($rows as $row) {
                    $values = (array) $row;
                    unset($values['id'], $values['aturan_aktif'], $values['dokumen_aktif']);
                    $values['aktif'] = $row->aturan_aktif && $row->dokumen_aktif;
                    DB::table('persyaratan_periode')->where('id', $row->id)->update($values);
                }
            }, 'aturan.id', 'id');

        Schema::table('users', function (Blueprint $table): void {
            $table->string('versi_privasi_disetujui', 64)->nullable();
            $table->dateTime('privasi_disetujui_pada')->nullable();
        });

        $latestPrivacy = DB::table('persetujuan as newer')
            ->whereColumn('newer.pengguna_id', 'p.pengguna_id')
            ->where('newer.jenis', 'privacy')
            ->where(fn ($query) => $query
                ->whereColumn('newer.disetujui_pada', '>', 'p.disetujui_pada')
                ->orWhere(fn ($tie) => $tie->whereColumn('newer.disetujui_pada', 'p.disetujui_pada')->whereColumn('newer.id', '>', 'p.id')));
        DB::table('persetujuan as p')->where('p.jenis', 'privacy')->whereNotExists($latestPrivacy)
            ->select('p.id', 'p.pengguna_id', 'p.versi_teks', 'p.disetujui_pada')
            ->chunkById(250, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('users')->where('id', $row->pengguna_id)->update([
                        'versi_privasi_disetujui' => $row->versi_teks,
                        'privasi_disetujui_pada' => $row->disetujui_pada,
                    ]);
                }
            }, 'p.id', 'id');

        Schema::table('persyaratan_periode', function (Blueprint $table): void {
            $table->dropForeign(['persyaratan_id']);
        });
        Schema::table('persyaratan_periode', function (Blueprint $table): void {
            $table->dropColumn('persyaratan_id');
        });
        Schema::drop('persyaratan');
        Schema::drop('persetujuan');
    }

    public function down(): void
    {
        throw new LogicException('Migrasi ini tidak dapat dibalik tanpa cadangan database sebelum migrasi.');
    }
};
