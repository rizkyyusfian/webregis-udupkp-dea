<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\ApplicationStateMachine;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FinalizeVerificationRequest;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\RegistrationSubmission;
use App\Models\UpkpLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class ApplicationReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'periode_id' => ['nullable', 'integer', 'exists:periode_pendaftaran,id'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategori_ujian,id'],
            'jenjang_upkp_id' => ['nullable', 'integer', 'exists:jenjang_upkp,id'],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'institution' => ['nullable', 'string', 'max:255'],
            'submitted_from' => ['nullable', 'date'],
            'submitted_until' => ['nullable', 'date', 'after_or_equal:submitted_from'],
        ]);

        $applications = Registration::query()
            ->with(['participant.participantProfile.institution', 'participant.participantProfile.workUnit', 'period', 'category', 'upkpLevel'])
            ->withCount('submissions')
            ->whereNot('status', ApplicationStatus::Draft)
            ->when($filters['periode_id'] ?? null, fn ($query, $value) => $query->where('periode_id', $value))
            ->when($filters['kategori_id'] ?? null, fn ($query, $value) => $query->where('kategori_id', $value))
            ->when($filters['jenjang_upkp_id'] ?? null, fn ($query, $value) => $query->where('jenjang_upkp_id', $value))
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['institution'] ?? null, fn ($query, $value) => $query->whereHas('participant.participantProfile', fn ($profile) => $profile
                ->whereHas('institution', fn ($institution) => $institution->where('nama', 'like', '%'.$value.'%'))
                ->orWhere('nama_instansi_luar', 'like', '%'.$value.'%')))
            ->when($filters['submitted_from'] ?? null, fn ($query, $value) => $query->whereDate('dikirim_pada', '>=', $value))
            ->when($filters['submitted_until'] ?? null, fn ($query, $value) => $query->whereDate('dikirim_pada', '<=', $value))
            ->latest('dikirim_pada')
            ->paginate(25)->withQueryString();

        return view('admin.applications.index', [
            'applications' => $applications,
            'periods' => RegistrationPeriod::query()->latest('dibuka_pada')->get(),
            'categories' => ExamCategory::query()->orderBy('urutan')->get(),
            'levels' => UpkpLevel::query()->orderBy('urutan')->get(),
            'statuses' => ApplicationStatus::cases(),
        ]);
    }

    public function review(Registration $registration): View
    {
        $registration->load(['period', 'category', 'upkpLevel', 'participant.participantProfile.institution', 'participant.participantProfile.workUnit', 'submissions', 'statusHistories.actor']);
        $submission = $this->latestSubmission($registration);

        return view('admin.applications.review', compact('registration', 'submission'));
    }

    public function history(Registration $registration): View
    {
        $registration->load(['period', 'category', 'upkpLevel', 'participant.participantProfile', 'statusHistories.actor']);

        return view('admin.applications.history', compact('registration'));
    }

    public function requestRevision(FinalizeVerificationRequest $request, Registration $registration, ApplicationStateMachine $machine): RedirectResponse
    {
        $machine->transition($registration, ApplicationStatus::RevisionRequired, $request->user(), $request->validated('reason'));

        return $this->backWith('Permintaan perbaikan telah dikirim kepada peserta.');
    }

    public function verify(FinalizeVerificationRequest $request, Registration $registration, ApplicationStateMachine $machine): RedirectResponse
    {
        $machine->transition($registration, ApplicationStatus::Verified, $request->user());

        return $this->backWith('Pengajuan berhasil ditetapkan Terverifikasi.');
    }

    public function markIneligible(FinalizeVerificationRequest $request, Registration $registration, ApplicationStateMachine $machine): RedirectResponse
    {
        $machine->transition($registration, ApplicationStatus::Ineligible, $request->user(), $request->validated('reason'));

        return $this->backWith('Pengajuan ditetapkan Tidak Memenuhi Syarat.');
    }

    public function cancel(FinalizeVerificationRequest $request, Registration $registration, ApplicationStateMachine $machine): RedirectResponse
    {
        $machine->transition($registration, ApplicationStatus::Cancelled, $request->user(), $request->validated('reason'));

        return $this->backWith('Pengajuan dibatalkan dan tetap disimpan sebagai riwayat.');
    }

    private function latestSubmission(Registration $registration): RegistrationSubmission
    {
        return $registration->submissions()->latest('urutan')->firstOrFail();
    }

    private function backWith(string $message): RedirectResponse
    {
        return back()->with('status', $message);
    }
}
