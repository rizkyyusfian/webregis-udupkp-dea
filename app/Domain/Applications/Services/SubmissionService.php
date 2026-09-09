<?php

namespace App\Domain\Applications\Services;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\Consent;
use App\Models\DocumentUpload;
use App\Models\ParticipantProfile;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\RegistrationSubmission;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SubmissionService
{
    public function __construct(
        private readonly RequirementResolver $requirementResolver,
        private readonly ApplicationCodeGenerator $codeGenerator,
        private readonly ApplicationStateMachine $stateMachine,
        private readonly RevisionScope $revisionScope,
        private readonly EligibilityEvaluator $eligibilityEvaluator,
        private readonly EligibilityFingerprint $eligibilityFingerprint,
    ) {}

    public function submit(
        Registration $registration,
        User $actor,
        string $declarationVersion,
        ?string $requestToken = null,
    ): RegistrationSubmission {
        if ($declarationVersion !== 'truth-v1') {
            throw ValidationException::withMessages(['versi_pernyataan' => 'Versi pernyataan kebenaran data tidak valid.']);
        }

        $idempotencyKey = hash('sha256', $registration->id.'|'.($requestToken ?? (string) Str::uuid()));

        return DB::transaction(function () use ($registration, $actor, $declarationVersion, $idempotencyKey): RegistrationSubmission {
            $locked = Registration::query()
                ->with(['participant.participantProfile.institution', 'participant.participantProfile.workUnit', 'participant.participantProfile.educationLevel', 'participant.participantProfile.rankGrade', 'participant.participantProfile.echelonReference', 'category', 'upkpLevel'])
                ->lockForUpdate()
                ->findOrFail($registration->id);

            if ($locked->peserta_id !== $actor->id) {
                abort(403);
            }

            $existing = $locked->submissions()->where('kunci_idempotensi', $idempotencyKey)->first();

            if ($existing instanceof RegistrationSubmission) {
                return $existing;
            }

            if ($locked->status === ApplicationStatus::Submitted) {
                return $locked->submissions()->latest('urutan')->firstOrFail();
            }

            if ($locked->status !== ApplicationStatus::Draft) {
                throw ValidationException::withMessages(['registration' => 'Pengajuan tidak lagi berstatus draf.']);
            }

            $period = RegistrationPeriod::query()->lockForUpdate()->findOrFail($locked->periode_id);
            $profile = $locked->participant->participantProfile;
            $errors = $this->submissionErrors($locked, $period, $profile);

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $eligibility = $this->eligibilityEvaluator->evaluate(
                $profile,
                $locked->category,
                data_get($locked->data_draf, 'paper_title'),
                $locked->pendidikan_sesuai_jabatan,
                CarbonImmutable::now('Asia/Jayapura'),
            );
            $currentFingerprint = $this->eligibilityFingerprint->for($profile, $locked);

            if (! $eligibility->eligible || ! $locked->hasCurrentEligibility($currentFingerprint)) {
                throw ValidationException::withMessages([
                    'eligibility' => 'Periksa kembali kelayakan menggunakan data terbaru sebelum mengirim pengajuan.',
                ]);
            }

            $resolved = $this->requirementResolver->forApplication($locked);
            $documents = DocumentUpload::query()
                ->latest()
                ->where('pemilik_id', $actor->id)
                ->whereIn('persyaratan_periode_id', $resolved->pluck('id'))
                ->where('terbaru', true)
                ->get()
                ->keyBy('persyaratan_periode_id');
            $missing = $resolved
                ->filter(fn ($item): bool => $item->wajib && $item->requirement->kode !== 'biodata')
                ->reject(fn ($item): bool => $documents->has($item->id));

            if ($missing->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'documents' => 'Lengkapi berkas wajib: '.$missing->pluck('requirement.nama')->implode(', ').'.',
                ]);
            }

            $code = $this->codeGenerator->next($period, $locked->category);
            $sequence = (int) str($code)->afterLast('-')->toString();
            $now = now();
            $submission = $locked->submissions()->create([
                'urutan' => ((int) $locked->submissions()->max('urutan')) + 1,
                'kunci_idempotensi' => $idempotencyKey,
                'snapshot_profil' => $profile->snapshot(),
                'snapshot_pendaftaran' => [
                    'code' => $code,
                    'urutan_kode' => $sequence,
                    'periode_id' => $period->id,
                    'period_name' => $period->nama,
                    'kategori_id' => $locked->kategori_id,
                    'category_code' => $locked->category->kode,
                    'category_name' => $locked->category->nama,
                    'jenjang_upkp_id' => $locked->jenjang_upkp_id,
                    'upkp_level_code' => $locked->upkpLevel?->kode,
                    'upkp_level_name' => $locked->upkpLevel?->nama,
                    'category_data' => $locked->data_draf ?? [],
                    'eligibility_snapshot' => $eligibility->toArray(),
                    'konfirmasi_peringatan_luar' => $locked->konfirmasi_peringatan_luar,
                ],
                'snapshot_persyaratan' => $resolved->map(fn ($item): array => [
                    'persyaratan_periode_id' => $item->id,
                    'kode' => $item->requirement->kode,
                    'nama' => $item->requirement->nama,
                    'requirement_version' => $item->requirement->versi,
                    'wajib' => $item->wajib,
                    'kondisi' => $item->kondisi->value,
                    'condition_label' => $item->kondisi->label(),
                    'ekstensi_diizinkan' => $item->requirement->ekstensi_diizinkan,
                    'tipe_mime_diizinkan' => $item->requirement->tipe_mime_diizinkan,
                    'ukuran_maksimal_kb' => $item->requirement->ukuran_maksimal_kb,
                    'unggahan_dokumen_id' => $documents->get($item->id)?->id,
                    'document_version' => $documents->get($item->id)?->versi,
                    'document_checksum' => $documents->get($item->id)?->hash_sha256,
                ])->values()->all(),
                'versi_pernyataan' => $declarationVersion,
                'pernyataan_disetujui_pada' => $now,
                'dikirim_pada' => $now,
                'dikirim_oleh' => $actor->id,
            ]);

            Consent::create([
                'pengguna_id' => $actor->id,
                'pendaftaran_id' => $locked->id,
                'jenis' => 'truth_declaration',
                'versi_teks' => $declarationVersion,
                'disetujui_pada' => $now,
            ]);

            $locked->update([
                'kode' => $code,
                'urutan_kode' => $sequence,
                'dikirim_pada' => $now,
            ]);
            $this->stateMachine->transition($locked, ApplicationStatus::Submitted, $actor);

            return $submission;
        }, 3);
    }

    public function resubmit(Registration $registration, User $actor): RegistrationSubmission
    {
        return DB::transaction(function () use ($registration, $actor): RegistrationSubmission {
            $locked = Registration::query()
                ->with(['participant.participantProfile.institution', 'participant.participantProfile.workUnit', 'period'])
                ->lockForUpdate()->findOrFail($registration->id);

            if ($locked->peserta_id !== $actor->id) {
                abort(403);
            }

            if ($locked->status === ApplicationStatus::Resubmitted) {
                return $locked->submissions()->latest('urutan')->firstOrFail();
            }

            if ($locked->status !== ApplicationStatus::RevisionRequired) {
                throw ValidationException::withMessages(['status' => 'Pengajuan tidak sedang dalam tahap perbaikan.']);
            }

            $period = RegistrationPeriod::query()->lockForUpdate()->findOrFail($locked->periode_id);

            if (! $period->isOpenAt(now())) {
                throw ValidationException::withMessages(['period' => 'Perbaikan hanya dapat dikirim selama periode registrasi masih terbuka.']);
            }

            $scope = $this->revisionScope->for($locked);
            $latest = $scope['submission'];
            $profile = $locked->participant->participantProfile;
            $currentProfileSnapshot = $profile->snapshot();
            $errors = [];

            if (! $profile->isComplete()) {
                $errors['profile'] = 'Data profil hasil perbaikan belum lengkap atau referensinya tidak aktif.';
            }

            $periodRequirementIds = collect($latest->snapshot_persyaratan)->pluck('persyaratan_periode_id')->filter();
            $documents = DocumentUpload::query()
                ->where('pemilik_id', $actor->id)
                ->whereIn('persyaratan_periode_id', $periodRequirementIds)
                ->where('terbaru', true)
                ->lockForUpdate()->get()->keyBy('persyaratan_periode_id');

            $profileChanged = $scope['profile']->keys()->contains(
                fn (string $field): bool => ($currentProfileSnapshot[$field] ?? null) !== ($latest->snapshot_profil[$field] ?? null)
            );
            $documentChanged = $scope['documents']->contains(function (array $entry) use ($documents): bool {
                $snapshot = $entry['snapshot'];
                $replacement = $documents->get($snapshot['persyaratan_periode_id']);

                return $replacement && $replacement->versi > (int) ($snapshot['document_version'] ?? 0);
            });

            if (! $profileChanged && ! $documentChanged) {
                $errors['revision'] = 'Ubah minimal satu data profil atau unggah satu dokumen baru sebelum mengirim perbaikan.';
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $now = now();
            $sequence = ((int) $locked->submissions()->max('urutan')) + 1;
            $requirementSnapshot = collect($latest->snapshot_persyaratan)->map(function (array $snapshot) use ($documents): array {
                $document = $documents->get($snapshot['persyaratan_periode_id'] ?? null);

                return [
                    ...$snapshot,
                    'unggahan_dokumen_id' => $document?->id,
                    'document_version' => $document?->versi,
                    'document_checksum' => $document?->hash_sha256,
                ];
            })->values()->all();
            $submission = $locked->submissions()->create([
                'urutan' => $sequence,
                'kunci_idempotensi' => hash('sha256', $locked->id.'|revision|'.$sequence),
                'snapshot_profil' => $currentProfileSnapshot,
                'snapshot_pendaftaran' => [
                    ...$latest->snapshot_pendaftaran,
                    'category_data' => $locked->data_draf ?? [],
                ],
                'snapshot_persyaratan' => $requirementSnapshot,
                'versi_pernyataan' => $latest->versi_pernyataan,
                'pernyataan_disetujui_pada' => $latest->pernyataan_disetujui_pada,
                'dikirim_pada' => $now,
                'dikirim_oleh' => $actor->id,
            ]);

            $this->stateMachine->transition($locked, ApplicationStatus::Resubmitted, $actor);

            return $submission;
        }, 3);
    }

    /** @return array<string, string> */
    private function submissionErrors(Registration $registration, RegistrationPeriod $period, ?ParticipantProfile $profile): array
    {
        $errors = [];

        if (! $period->isOpenAt(now())) {
            $errors['period'] = 'Periode registrasi sudah ditutup atau belum dibuka.';
        }

        if (! $profile?->isComplete()) {
            $errors['profile'] = 'Profil peserta harus dilengkapi sebelum pengajuan dikirim.';
        }

        if (! $registration->category->aktif) {
            $errors['kategori_id'] = 'Kategori yang dipilih sudah tidak aktif.';
        }

        if ($registration->category->kode === 'upkp' && (! $registration->upkpLevel || ! $registration->upkpLevel->aktif)) {
            $errors['jenjang_upkp_id'] = 'Jenjang UPKP aktif wajib dipilih.';
        }

        if ($registration->category->kode !== 'upkp' && $registration->jenjang_upkp_id !== null) {
            $errors['jenjang_upkp_id'] = 'Jenjang hanya dapat digunakan untuk kategori UPKP.';
        }

        return $errors;
    }
}
