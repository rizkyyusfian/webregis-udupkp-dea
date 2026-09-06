<?php

namespace App\Domain\Applications\Services;

use App\Domain\Applications\Enums\VerificationResult;
use App\Models\ParticipantProfile;
use App\Models\Registration;
use App\Models\RegistrationSubmission;
use Illuminate\Support\Collection;

final class RevisionScope
{
    /** @return array{submission: RegistrationSubmission, profile: Collection, documents: Collection} */
    public function for(Registration $registration): array
    {
        $submission = $registration->submissions()->with('verificationItems')->latest('sequence')->firstOrFail();
        $revisionItems = $submission->verificationItems
            ->where('result', VerificationResult::RevisionRequired)
            ->keyBy('requirement_snapshot_key');
        $profileFields = $revisionItems
            ->filter(fn ($item): bool => str_starts_with($item->requirement_snapshot_key, 'profile:'))
            ->filter(fn ($item): bool => in_array(str($item->requirement_snapshot_key)->after('profile:')->toString(), ParticipantProfile::PROFILE_FIELDS, true))
            ->mapWithKeys(fn ($item): array => [str($item->requirement_snapshot_key)->after('profile:')->toString() => $item]);
        $documentSnapshots = collect($submission->requirement_snapshot)
            ->filter(fn (array $snapshot): bool => $revisionItems->has($snapshot['code']))
            ->mapWithKeys(fn (array $snapshot): array => [$snapshot['code'] => [
                'snapshot' => $snapshot,
                'item' => $revisionItems->get($snapshot['code']),
            ]]);

        return ['submission' => $submission, 'profile' => $profileFields, 'documents' => $documentSnapshots];
    }
}
