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
            throw ValidationException::withMessages(['declaration_version' => 'Versi pernyataan kebenaran data tidak valid.']);
        }

        $idempotencyKey = hash('sha256', $registration->id.'|'.($requestToken ?? (string) Str::uuid()));

        return DB::transaction(function () use ($registration, $actor, $declarationVersion, $idempotencyKey): RegistrationSubmission {
            $locked = Registration::query()
                ->with(['participant.participantProfile.institution', 'participant.participantProfile.workUnit', 'participant.participantProfile.educationLevel', 'participant.participantProfile.rankGrade', 'participant.participantProfile.echelonReference', 'category', 'upkpLevel'])
                ->lockForUpdate()
                ->findOrFail($registration->id);

            if ($locked->participant_id !== $actor->id) {
                abort(403);
            }

            $existing = $locked->submissions()->where('idempotency_key', $idempotencyKey)->first();

            if ($existing instanceof RegistrationSubmission) {
                return $existing;
            }

            if ($locked->status === ApplicationStatus::Submitted) {
                return $locked->submissions()->latest('sequence')->firstOrFail();
            }

            if ($locked->status !== ApplicationStatus::Draft) {
                throw ValidationException::withMessages(['registration' => 'Pengajuan tidak lagi berstatus draf.']);
            }

            $period = RegistrationPeriod::query()->lockForUpdate()->findOrFail($locked->period_id);
            $profile = $locked->participant->participantProfile;
            $errors = $this->submissionErrors($locked, $period, $profile);

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $eligibility = $this->eligibilityEvaluator->evaluate(
                $profile,
                $locked->category,
                data_get($locked->draft_data, 'paper_title'),
                $locked->degree_matches_position,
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
                ->where('owner_id', $actor->id)
                ->whereIn('period_requirement_id', $resolved->pluck('id'))
                ->where('is_latest', true)
                ->get()
                ->keyBy('period_requirement_id');
            $missing = $resolved
                ->filter(fn ($item): bool => $item->is_required && $item->requirement->code !== 'biodata')
                ->reject(fn ($item): bool => $documents->has($item->id));

            if ($missing->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'documents' => 'Lengkapi berkas wajib: '.$missing->pluck('requirement.name')->implode(', ').'.',
                ]);
            }

            $code = $this->codeGenerator->next($period, $locked->category);
            $sequence = (int) str($code)->afterLast('-')->toString();
            $now = now();
            $submission = $locked->submissions()->create([
                'sequence' => ((int) $locked->submissions()->max('sequence')) + 1,
                'idempotency_key' => $idempotencyKey,
                'profile_snapshot' => $profile->snapshot(),
                'application_snapshot' => [
                    'code' => $code,
                    'code_sequence' => $sequence,
                    'period_id' => $period->id,
                    'period_name' => $period->name,
                    'category_id' => $locked->category_id,
                    'category_code' => $locked->category->code,
                    'category_name' => $locked->category->name,
                    'upkp_level_id' => $locked->upkp_level_id,
                    'upkp_level_code' => $locked->upkpLevel?->code,
                    'upkp_level_name' => $locked->upkpLevel?->name,
                    'category_data' => $locked->draft_data ?? [],
                    'eligibility_snapshot' => $eligibility->toArray(),
                    'outside_warning_confirmed' => $locked->outside_warning_confirmed,
                ],
                'requirement_snapshot' => $resolved->map(fn ($item): array => [
                    'period_requirement_id' => $item->id,
                    'code' => $item->requirement->code,
                    'name' => $item->requirement->name,
                    'requirement_version' => $item->requirement->version,
                    'is_required' => $item->is_required,
                    'condition' => $item->condition->value,
                    'condition_label' => $item->condition->label(),
                    'accepted_extensions' => $item->requirement->accepted_extensions,
                    'accepted_mime_types' => $item->requirement->accepted_mime_types,
                    'max_size_kb' => $item->requirement->max_size_kb,
                    'document_upload_id' => $documents->get($item->id)?->id,
                    'document_version' => $documents->get($item->id)?->version,
                    'document_checksum' => $documents->get($item->id)?->checksum_sha256,
                ])->values()->all(),
                'declaration_version' => $declarationVersion,
                'declaration_accepted_at' => $now,
                'submitted_at' => $now,
                'submitted_by' => $actor->id,
            ]);

            Consent::create([
                'user_id' => $actor->id,
                'registration_id' => $locked->id,
                'type' => 'truth_declaration',
                'text_version' => $declarationVersion,
                'accepted_at' => $now,
            ]);

            $locked->update([
                'code' => $code,
                'code_sequence' => $sequence,
                'submitted_at' => $now,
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

            if ($locked->participant_id !== $actor->id) {
                abort(403);
            }

            if ($locked->status === ApplicationStatus::Resubmitted) {
                return $locked->submissions()->latest('sequence')->firstOrFail();
            }

            if ($locked->status !== ApplicationStatus::RevisionRequired) {
                throw ValidationException::withMessages(['status' => 'Pengajuan tidak sedang dalam tahap perbaikan.']);
            }

            $period = RegistrationPeriod::query()->lockForUpdate()->findOrFail($locked->period_id);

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

            foreach ($scope['profile'] as $field => $item) {
                if (($currentProfileSnapshot[$field] ?? null) === ($latest->profile_snapshot[$field] ?? null)) {
                    $errors[$field] = 'Bagian yang diminta belum diperbarui.';
                }
            }

            $periodRequirementIds = collect($latest->requirement_snapshot)->pluck('period_requirement_id')->filter();
            $documents = DocumentUpload::query()
                ->where('owner_id', $actor->id)
                ->whereIn('period_requirement_id', $periodRequirementIds)
                ->where('is_latest', true)
                ->lockForUpdate()->get()->keyBy('period_requirement_id');

            foreach ($scope['documents'] as $code => $entry) {
                $snapshot = $entry['snapshot'];
                $replacement = $documents->get($snapshot['period_requirement_id']);

                if (! $replacement || $replacement->version <= (int) ($snapshot['document_version'] ?? 0)) {
                    $errors['document_'.$code] = 'Dokumen pengganti belum diunggah.';
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $now = now();
            $sequence = ((int) $locked->submissions()->max('sequence')) + 1;
            $requirementSnapshot = collect($latest->requirement_snapshot)->map(function (array $snapshot) use ($documents): array {
                $document = $documents->get($snapshot['period_requirement_id'] ?? null);

                return [
                    ...$snapshot,
                    'document_upload_id' => $document?->id,
                    'document_version' => $document?->version,
                    'document_checksum' => $document?->checksum_sha256,
                ];
            })->values()->all();
            $submission = $locked->submissions()->create([
                'sequence' => $sequence,
                'idempotency_key' => hash('sha256', $locked->id.'|revision|'.$sequence),
                'profile_snapshot' => $currentProfileSnapshot,
                'application_snapshot' => [
                    ...$latest->application_snapshot,
                    'category_data' => $locked->draft_data ?? [],
                ],
                'requirement_snapshot' => $requirementSnapshot,
                'declaration_version' => $latest->declaration_version,
                'declaration_accepted_at' => $latest->declaration_accepted_at,
                'submitted_at' => $now,
                'submitted_by' => $actor->id,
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

        if (! $registration->category->is_active) {
            $errors['category_id'] = 'Kategori yang dipilih sudah tidak aktif.';
        }

        if ($registration->category->code === 'upkp' && (! $registration->upkpLevel || ! $registration->upkpLevel->is_active)) {
            $errors['upkp_level_id'] = 'Jenjang UPKP aktif wajib dipilih.';
        }

        if ($registration->category->code !== 'upkp' && $registration->upkp_level_id !== null) {
            $errors['upkp_level_id'] = 'Jenjang hanya dapat digunakan untuk kategori UPKP.';
        }

        return $errors;
    }
}
