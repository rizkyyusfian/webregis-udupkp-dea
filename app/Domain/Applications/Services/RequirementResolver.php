<?php

namespace App\Domain\Applications\Services;

use App\Domain\Applications\Enums\RequirementCondition;
use App\Models\ParticipantProfile;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use Illuminate\Support\Collection;
use LogicException;

final class RequirementResolver
{
    /** @return Collection<int, PeriodRequirement> */
    public function forApplication(Registration $registration): Collection
    {
        $profile = $registration->participant?->participantProfile;

        if (! $profile instanceof ParticipantProfile) {
            throw new LogicException('Profil peserta harus tersedia sebelum persyaratan ditentukan.');
        }

        $requirements = PeriodRequirement::query()
            ->active()
            ->where('period_id', $registration->period_id)
            ->whereHas('requirement', fn ($query) => $query->active())
            ->where(fn ($query) => $query
                ->whereNull('category_id')
                ->orWhere('category_id', $registration->category_id))
            ->where(fn ($query) => $query
                ->whereNull('upkp_level_id')
                ->orWhere('upkp_level_id', $registration->upkp_level_id))
            ->with('requirement')
            ->get()
            ->filter(fn (PeriodRequirement $item): bool => $this->conditionMatches($item->condition, $profile));

        return $requirements
            ->sort(function (PeriodRequirement $left, PeriodRequirement $right): int {
                return $this->specificity($right) <=> $this->specificity($left)
                    ?: $left->sort_order <=> $right->sort_order
                    ?: $left->id <=> $right->id;
            })
            ->unique(fn (PeriodRequirement $item): string => $item->requirement->code)
            ->sortBy(fn (PeriodRequirement $item): array => [$item->sort_order, $item->requirement->name])
            ->values();
    }

    private function conditionMatches(RequirementCondition $condition, ParticipantProfile $profile): bool
    {
        return match ($condition) {
            RequirementCondition::Always => true,
            RequirementCondition::NewlyTransferred => $profile->is_newly_transferred,
            RequirementCondition::HoldsPosition => $profile->holds_position,
            RequirementCondition::OutsideInstitution => $profile->origin_type === ParticipantProfile::ORIGIN_OUTSIDE,
        };
    }

    private function specificity(PeriodRequirement $item): int
    {
        return ($item->category_id !== null ? 4 : 0)
            + ($item->upkp_level_id !== null ? 2 : 0)
            + ($item->condition !== RequirementCondition::Always ? 1 : 0);
    }
}
