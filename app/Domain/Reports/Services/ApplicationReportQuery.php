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
            ->when($filters['periode_id'] ?? null, fn (Builder $query, int|string $value) => $query->where('periode_id', $value))
            ->when($filters['kategori_id'] ?? null, fn (Builder $query, int|string $value) => $query->where('kategori_id', $value))
            ->when($filters['jenjang_upkp_id'] ?? null, fn (Builder $query, int|string $value) => $query->where('jenjang_upkp_id', $value))
            ->when($filters['status'] ?? null, fn (Builder $query, string $value) => $query->where('status', $value))
            ->when($filters['institution'] ?? null, fn (Builder $query, string $value) => $query->whereHas(
                'participant.participantProfile',
                fn (Builder $profile) => $profile
                    ->whereHas('institution', fn (Builder $institution) => $institution->where('nama', 'like', '%'.$value.'%'))
                    ->orWhere('nama_instansi_luar', 'like', '%'.$value.'%'),
            ))
            ->when($filters['submitted_from'] ?? null, fn (Builder $query, string $value) => $query->whereDate('dikirim_pada', '>=', $value))
            ->when($filters['submitted_to'] ?? null, fn (Builder $query, string $value) => $query->whereDate('dikirim_pada', '<=', $value))
            ->orderByDesc('dikirim_pada')
            ->orderByDesc('id');
    }

    /** @return Collection<int, array<string, mixed>> */
    public function rows(Collection $pendaftaran): Collection
    {
        return $pendaftaran->map(function (Registration $registration): array {
            $profile = $registration->participant->participantProfile;

            return [
                'id' => $registration->id,
                'kode' => $registration->kode ?? '—',
                'display_name' => $profile?->display_name ?? $registration->participant->name,
                'nip' => $registration->participant->nip,
                'institution' => $profile?->institution?->nama ?? $profile?->nama_instansi_luar ?? '—',
                'work_unit' => $profile?->workUnit?->nama ?? $profile?->nama_unit_kerja_luar ?? '—',
                'period' => $registration->period->nama,
                'category' => $registration->category->nama,
                'level' => $registration->upkpLevel?->nama,
                'status' => $registration->status->label(),
                'dikirim_pada' => $registration->dikirim_pada,
                'submission_sequence' => $registration->latestSubmission?->urutan,
                'review_url' => $registration->latestSubmission ? route('admin.applications.review', $registration) : null,
            ];
        });
    }

    /** @return array{total: int, categories: array<string, int>, levels: array<string, int>, instansi: array<string, int>, statuses: array<string, int>} */
    public function summarize(Collection $pendaftaran): array
    {
        $counts = fn (callable $value): array => $pendaftaran
            ->map($value)
            ->filter(fn (?string $label): bool => filled($label))
            ->countBy()
            ->sortKeys()
            ->all();

        return [
            'total' => $pendaftaran->count(),
            'categories' => $counts(fn (Registration $registration): string => $registration->category->nama),
            'levels' => $counts(fn (Registration $registration): ?string => $registration->upkpLevel?->nama),
            'instansi' => $counts(function (Registration $registration): string {
                $profile = $registration->participant->participantProfile;

                return $profile?->institution?->nama ?? $profile?->nama_instansi_luar ?? '—';
            }),
            'statuses' => $counts(fn (Registration $registration): string => $registration->status->label()),
        ];
    }
}
