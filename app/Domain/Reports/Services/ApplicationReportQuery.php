<?php

namespace App\Domain\Reports\Services;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ApplicationReportQuery
{
    /** @param array<string, mixed> $filters */
    public function fromFilters(array $filters): Builder
    {
        return Registration::query()
            ->with([
                'participant.participantProfile.institution',
                'participant.participantProfile.workUnit',
                'period',
                'category',
                'upkpLevel',
                'latestSubmission',
            ])
            ->whereNot('status', ApplicationStatus::Draft)
            ->when($filters['period_id'] ?? null, fn (Builder $query, int|string $value) => $query->where('period_id', $value))
            ->when($filters['category_id'] ?? null, fn (Builder $query, int|string $value) => $query->where('category_id', $value))
            ->when($filters['upkp_level_id'] ?? null, fn (Builder $query, int|string $value) => $query->where('upkp_level_id', $value))
            ->when($filters['status'] ?? null, fn (Builder $query, string $value) => $query->where('status', $value))
            ->when($filters['institution'] ?? null, fn (Builder $query, string $value) => $query->whereHas(
                'participant.participantProfile',
                fn (Builder $profile) => $profile
                    ->whereHas('institution', fn (Builder $institution) => $institution->where('name', 'like', '%'.$value.'%'))
                    ->orWhere('outside_institution_name', 'like', '%'.$value.'%'),
            ))
            ->when($filters['submitted_from'] ?? null, fn (Builder $query, string $value) => $query->whereDate('submitted_at', '>=', $value))
            ->when($filters['submitted_to'] ?? null, fn (Builder $query, string $value) => $query->whereDate('submitted_at', '<=', $value))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');
    }

    /** @return Collection<int, array<string, mixed>> */
    public function rows(Collection $registrations): Collection
    {
        return $registrations->map(function (Registration $registration): array {
            $profile = $registration->participant->participantProfile;

            return [
                'id' => $registration->id,
                'code' => $registration->code ?? '—',
                'display_name' => $profile?->display_name ?? $registration->participant->name,
                'nip' => $registration->participant->nip,
                'institution' => $profile?->institution?->name ?? $profile?->outside_institution_name ?? '—',
                'work_unit' => $profile?->workUnit?->name ?? $profile?->outside_work_unit_name ?? '—',
                'period' => $registration->period->name,
                'category' => $registration->category->name,
                'level' => $registration->upkpLevel?->name,
                'status' => $registration->status->label(),
                'submitted_at' => $registration->submitted_at,
                'submission_sequence' => $registration->latestSubmission?->sequence,
                'review_url' => $registration->latestSubmission ? route('admin.applications.review', $registration) : null,
            ];
        });
    }

    /** @return array{total: int, categories: array<string, int>, levels: array<string, int>, institutions: array<string, int>, statuses: array<string, int>} */
    public function summarize(Collection $registrations): array
    {
        $counts = fn (callable $value): array => $registrations
            ->map($value)
            ->filter(fn (?string $label): bool => filled($label))
            ->countBy()
            ->sortKeys()
            ->all();

        return [
            'total' => $registrations->count(),
            'categories' => $counts(fn (Registration $registration): string => $registration->category->name),
            'levels' => $counts(fn (Registration $registration): ?string => $registration->upkpLevel?->name),
            'institutions' => $counts(function (Registration $registration): string {
                $profile = $registration->participant->participantProfile;

                return $profile?->institution?->name ?? $profile?->outside_institution_name ?? '—';
            }),
            'statuses' => $counts(fn (Registration $registration): string => $registration->status->label()),
        ];
    }
}
