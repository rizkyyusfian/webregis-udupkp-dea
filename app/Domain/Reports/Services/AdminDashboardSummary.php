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

        $categories = (clone $base)->join('kategori_ujian', 'kategori_ujian.id', '=', 'pendaftaran.kategori_id')
            ->select('kategori_ujian.nama', DB::raw('COUNT(*) as aggregate'))->groupBy('kategori_ujian.id', 'kategori_ujian.nama')
            ->orderByDesc('aggregate')->pluck('aggregate', 'kategori_ujian.nama')->map(fn ($count) => (int) $count)->all();

        $levels = (clone $base)->leftJoin('jenjang_upkp', 'jenjang_upkp.id', '=', 'pendaftaran.jenjang_upkp_id')
            ->selectRaw("COALESCE(jenjang_upkp.nama, 'Tidak menggunakan jenjang') as label, COUNT(*) as aggregate")
            ->groupByRaw("COALESCE(jenjang_upkp.nama, 'Tidak menggunakan jenjang')")
            ->orderByDesc('aggregate')->pluck('aggregate', 'label')->map(fn ($count) => (int) $count)->all();

        $instansi = (clone $base)
            ->join('users', 'users.id', '=', 'pendaftaran.peserta_id')
            ->leftJoin('profil_peserta', 'profil_peserta.pengguna_id', '=', 'users.id')
            ->leftJoin('unit_kerja', 'unit_kerja.id', '=', 'profil_peserta.unit_kerja_id')
            ->selectRaw("COALESCE(unit_kerja.nama, profil_peserta.nama_instansi_luar, 'Belum diisi') as label, COUNT(*) as aggregate")
            ->groupByRaw("COALESCE(unit_kerja.nama, profil_peserta.nama_instansi_luar, 'Belum diisi')")
            ->orderByDesc('aggregate')->limit(8)
            ->pluck('aggregate', 'label')->map(fn ($count) => (int) $count)->all();

        $queueStatuses = [ApplicationStatus::Submitted, ApplicationStatus::Resubmitted];
        $queue = Registration::query()
            ->with(['participant.participantProfile', 'period', 'category', 'upkpLevel'])
            ->whereIn('status', array_map(fn (ApplicationStatus $status) => $status->value, $queueStatuses))
            ->latest('dikirim_pada')->limit(8)->get();

        return [
            'totals' => [
                'all' => (int) $rawStatuses->sum(),
                'submitted' => (int) (($rawStatuses[ApplicationStatus::Submitted->value] ?? 0) + ($rawStatuses[ApplicationStatus::Resubmitted->value] ?? 0)),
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
            'instansi' => $instansi,
            'period' => RegistrationPeriod::query()->where('aktif', true)->latest('dibuka_pada')->first(),
            'queue' => $queue,
        ];
    }
}
