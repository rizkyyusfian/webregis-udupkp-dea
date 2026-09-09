<?php

namespace App\Domain\Applications\Services;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\ParticipantProfile;
use App\Models\Registration;
use App\Models\RegistrationSubmission;
use Illuminate\Support\Collection;

final class RevisionScope
{
    /** @return array{submission: RegistrationSubmission, profile: Collection, documents: Collection, note: ?string} */
    public function for(Registration $registration): array
    {
        $submission = $registration->submissions()->latest('urutan')->firstOrFail();
        $profileFields = collect(array_keys($submission->snapshot_profil))
            ->filter(fn (string $field): bool => in_array($field, ParticipantProfile::PROFILE_FIELDS, true))
            ->mapWithKeys(fn (string $field): array => [$field => true]);
        $documentSnapshots = collect($submission->snapshot_persyaratan)
            ->mapWithKeys(fn (array $snapshot): array => [$snapshot['kode'] => ['snapshot' => $snapshot]]);
        $history = $registration->statusHistories()
            ->where('status_tujuan', ApplicationStatus::RevisionRequired->value)
            ->latest('diubah_pada')->first();

        return ['submission' => $submission, 'profile' => $profileFields, 'documents' => $documentSnapshots, 'note' => $history?->alasan];
    }
}
