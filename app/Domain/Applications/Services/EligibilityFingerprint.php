<?php

namespace App\Domain\Applications\Services;

use App\Models\ParticipantProfile;
use App\Models\Registration;

final class EligibilityFingerprint
{
    public function for(ParticipantProfile $profile, Registration $registration): string
    {
        return hash('sha256', json_encode([
            'category_id' => $registration->category_id,
            'education_level_id' => $profile->education_level_id,
            'rank_grade_id' => $profile->rank_grade_id,
            'rank_tmt' => $profile->rank_tmt?->format('Y-m-d'),
            'position' => $profile->position,
            'holds_position' => $profile->holds_position,
            'echelon_id' => $profile->echelon_id,
            'origin_type' => $profile->origin_type,
            'is_newly_transferred' => $profile->is_newly_transferred,
            'paper_title' => trim((string) data_get($registration->draft_data, 'paper_title')),
            'degree_matches_position' => $registration->degree_matches_position,
        ], JSON_THROW_ON_ERROR));
    }
}
