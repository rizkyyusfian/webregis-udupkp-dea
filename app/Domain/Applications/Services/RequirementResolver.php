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

        $persyaratan = PeriodRequirement::query()
            ->active()
            ->where('periode_id', $registration->periode_id)
            ->whereHas('requirement', fn ($query) => $query->active())
            ->where(fn ($query) => $query
                ->whereNull('kategori_id')
                ->orWhere('kategori_id', $registration->kategori_id))
            ->where(fn ($query) => $query
                ->whereNull('jenjang_upkp_id')
                ->orWhere('jenjang_upkp_id', $registration->jenjang_upkp_id))
            ->with('requirement')
            ->get()
            ->filter(fn (PeriodRequirement $item): bool => $this->conditionMatches($item->kondisi, $profile));

        return $persyaratan
            ->sort(function (PeriodRequirement $left, PeriodRequirement $right): int {
                return $this->specificity($right) <=> $this->specificity($left)
                    ?: $left->urutan <=> $right->urutan
                    ?: $left->id <=> $right->id;
            })
            ->unique(fn (PeriodRequirement $item): string => $item->requirement->kode)
            ->sortBy(fn (PeriodRequirement $item): array => [$item->urutan, $item->requirement->nama])
            ->values();
    }

    private function conditionMatches(RequirementCondition $condition, ParticipantProfile $profile): bool
    {
        return match ($condition) {
            RequirementCondition::Always => true,
            RequirementCondition::NewlyTransferred => $profile->pegawai_baru_mutasi,
            RequirementCondition::HoldsPosition => $profile->menduduki_jabatan,
            RequirementCondition::OutsideInstitution => $profile->jenis_asal === ParticipantProfile::ORIGIN_OUTSIDE,
        };
    }

    private function specificity(PeriodRequirement $item): int
    {
        return ($item->kategori_id !== null ? 4 : 0)
            + ($item->jenjang_upkp_id !== null ? 2 : 0)
            + ($item->kondisi !== RequirementCondition::Always ? 1 : 0);
    }
}
