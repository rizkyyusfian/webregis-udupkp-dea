<?php

namespace Tests\Feature;

use App\Models\DocumentUpload;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class SimplifyRegistrationSchemaTest extends TestCase
{
    public function test_existing_rule_references_and_latest_privacy_survive_the_schema_upgrade(): void
    {
        // Keep this migration test separate from the suite's reusable in-memory database.
        $originalConnection = DB::getDefaultConnection();
        config(['database.connections.schema_upgrade' => config('database.connections.sqlite')]);
        DB::setDefaultConnection('schema_upgrade');

        try {
            $legacyMigrations = collect(glob(database_path('migrations/*.php')))
                ->filter(fn ($path) => strcmp(basename($path), '2026_11_15_000001') < 0)
                ->map(fn ($path) => 'database/migrations/'.basename($path))->values()->all();
            $this->artisan('migrate', ['--path' => $legacyMigrations])->assertSuccessful();

            $user = User::factory()->participant()->create();
            $period = RegistrationPeriod::factory()->create();
            $definition = DB::table('persyaratan')->insertGetId([
                'kode' => 'pas-foto', 'nama' => 'Pas foto lama', 'versi' => 2,
                'ekstensi_diizinkan' => json_encode(['png']), 'tipe_mime_diizinkan' => json_encode(['image/png']),
                'aktif' => false,
            ]);
            $rule = DB::table('persyaratan_periode')->insertGetId(['periode_id' => $period->id, 'persyaratan_id' => $definition]);
            $document = $user->documentUploads()->create([
                'persyaratan_periode_id' => $rule, 'versi' => 1, 'terbaru' => true,
                'media_penyimpanan' => 'private', 'jalur' => 'migration-example.png', 'nama_asli' => 'example.png',
                'ekstensi' => 'png', 'tipe_mime' => 'image/png', 'ukuran_bita' => 1, 'hash_sha256' => hash('sha256', 'example'),
            ]);
            $registration = Registration::factory()->for($user, 'participant')->create(['periode_id' => $period->id]);
            $snapshot = [['kode' => 'pas-foto', 'persyaratan_periode_id' => $rule, 'unggahan_dokumen_id' => $document->id]];
            $submission = $registration->submissions()->create([
                'urutan' => 1, 'kunci_idempotensi' => hash('sha256', 'schema-test'),
                'snapshot_profil' => [], 'snapshot_pendaftaran' => [], 'snapshot_persyaratan' => $snapshot,
                'versi_pernyataan' => 'truth-v1', 'pernyataan_disetujui_pada' => now(),
                'dikirim_pada' => now(), 'dikirim_oleh' => $user->id,
            ]);
            DB::table('persetujuan')->insert([
                ['pengguna_id' => $user->id, 'jenis' => 'privacy', 'versi_teks' => '2.0', 'disetujui_pada' => '2026-10-01 10:00:00'],
                ['pengguna_id' => $user->id, 'jenis' => 'privacy', 'versi_teks' => '1.0', 'disetujui_pada' => '2026-09-01 10:00:00'],
                ['pengguna_id' => $user->id, 'jenis' => 'truth_declaration', 'versi_teks' => 'truth-v1', 'disetujui_pada' => '2026-11-01 10:00:00'],
            ]);

            $this->artisan('migrate')->assertSuccessful();

            self::assertFalse(Schema::hasTable('persyaratan'));
            self::assertFalse(Schema::hasTable('persetujuan'));
            self::assertFalse(Schema::hasColumn('persyaratan_periode', 'persyaratan_id'));
            self::assertSame('2.0', $user->fresh()->versi_privasi_disetujui);
            self::assertSame('2026-10-01 10:00:00', $user->fresh()->privasi_disetujui_pada->toDateTimeString());
            $moved = PeriodRequirement::findOrFail($rule);
            self::assertSame(['pas-foto', 2, ['png'], false], [$moved->kode, $moved->versi, $moved->ekstensi_diizinkan, $moved->aktif]);
            self::assertSame($rule, DocumentUpload::findOrFail($document->id)->periodRequirement->id);
            self::assertSame($snapshot, $submission->fresh()->snapshot_persyaratan);
            self::assertSame('truth-v1', $submission->fresh()->versi_pernyataan);
            self::assertSame([], DB::select('PRAGMA foreign_key_check'));
            $framework = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];
            self::assertCount(16, array_diff(Schema::getTableListing(null, false), $framework));
        } finally {
            DB::purge('schema_upgrade');
            DB::setDefaultConnection($originalConnection);
        }
    }
}
