<?php

namespace App\Domain\Reports\Services;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use Illuminate\Support\Facades\DB;

final class AdminDashboardSummary
{
    /** @return array<string, mixed> */
    public function build(): array
    {
        $base = Registration::query()->where('status', '!=', ApplicationStatus::Draft->value);
        $rawStatuses = (clone $base)->select('status', DB::raw('COUNT(*) as aggregate'))->groupBy('status')->pluck('aggregate', 'status');
        $statusCounts = collect(ApplicationStatus::cases())
            ->reject(fn (ApplicationStatus $status) => $status === ApplicationStatus::Draft)
            ->mapWithKeys(fn (ApplicationStatus $status) => [$status->label() => (int) ($rawStatuses[$status->value] ?? 0)])
            ->all();

        $categories = (clone $base)->join('exam_categories', 'exam_categories.id', '=', 'registrations.category_id')
            ->select('exam_categories.name', DB::raw('COUNT(*) as aggregate'))->groupBy('exam_categories.id', 'exam_categories.name')
            ->orderByDesc('aggregate')->pluck('aggregate', 'exam_categories.name')->map(fn ($count) => (int) $count)->all();

        $levels = (clone $base)->leftJoin('upkp_levels', 'upkp_levels.id', '=', 'registrations.upkp_level_id')
            ->selectRaw("COALESCE(upkp_levels.name, 'Tidak menggunakan jenjang') as label, COUNT(*) as aggregate")
            ->groupByRaw("COALESCE(upkp_levels.name, 'Tidak menggunakan jenjang')")
            ->orderByDesc('aggregate')->pluck('aggregate', 'label')->map(fn ($count) => (int) $count)->all();

        $institutions = (clone $base)
            ->join('users', 'users.id', '=', 'registrations.participant_id')
            ->leftJoin('participant_profiles', 'participant_profiles.user_id', '=', 'users.id')
            ->leftJoin('work_units', 'work_units.id', '=', 'participant_profiles.work_unit_id')
            ->selectRaw("COALESCE(work_units.name, participant_profiles.outside_institution_name, 'Belum diisi') as label, COUNT(*) as aggregate")
            ->groupByRaw("COALESCE(work_units.name, participant_profiles.outside_institution_name, 'Belum diisi')")
            ->orderByDesc('aggregate')->limit(8)
            ->pluck('aggregate', 'label')->map(fn ($count) => (int) $count)->all();

        $queueStatuses = [ApplicationStatus::Submitted, ApplicationStatus::Resubmitted, ApplicationStatus::UnderReview];
        $queue = Registration::query()
            ->with(['participant.participantProfile', 'period', 'category', 'upkpLevel'])
            ->whereIn('status', array_map(fn (ApplicationStatus $status) => $status->value, $queueStatuses))
            ->latest('submitted_at')->limit(8)->get();

        return [
            'totals' => [
                'all' => (int) $rawStatuses->sum(),
                'submitted' => (int) (($rawStatuses[ApplicationStatus::Submitted->value] ?? 0) + ($rawStatuses[ApplicationStatus::Resubmitted->value] ?? 0)),
                'under_review' => (int) ($rawStatuses[ApplicationStatus::UnderReview->value] ?? 0),
                'revision_required' => (int) ($rawStatuses[ApplicationStatus::RevisionRequired->value] ?? 0),
                'verified' => (int) ($rawStatuses[ApplicationStatus::Verified->value] ?? 0),
                'ineligible' => (int) ($rawStatuses[ApplicationStatus::Ineligible->value] ?? 0),
                'needs_action' => (int) collect($queueStatuses)->sum(
                    fn (ApplicationStatus $status) => $rawStatuses[$status->value] ?? 0
                ),
            ],
            'statuses' => $statusCounts,
            'categories' => $categories,
            'levels' => $levels,
            'institutions' => $institutions,
            'period' => RegistrationPeriod::query()->where('is_active', true)->latest('opens_at')->first(),
            'queue' => $queue,
        ];
    }
}
