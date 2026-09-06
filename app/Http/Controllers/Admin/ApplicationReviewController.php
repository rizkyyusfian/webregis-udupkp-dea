<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Enums\VerificationResult;
use App\Domain\Applications\Services\ApplicationStateMachine;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FinalizeVerificationRequest;
use App\Http\Requests\Admin\SaveVerificationItemRequest;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\RegistrationSubmission;
use App\Models\UpkpLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ApplicationReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'period_id' => ['nullable', 'integer', 'exists:registration_periods,id'],
            'category_id' => ['nullable', 'integer', 'exists:exam_categories,id'],
            'upkp_level_id' => ['nullable', 'integer', 'exists:upkp_levels,id'],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'institution' => ['nullable', 'string', 'max:255'],
            'submitted_from' => ['nullable', 'date'],
            'submitted_until' => ['nullable', 'date', 'after_or_equal:submitted_from'],
        ]);

        $applications = Registration::query()
            ->with(['participant.participantProfile.institution', 'period', 'category', 'upkpLevel'])
            ->withCount('submissions')
            ->whereNot('status', ApplicationStatus::Draft)
            ->when($filters['period_id'] ?? null, fn ($query, $value) => $query->where('period_id', $value))
            ->when($filters['category_id'] ?? null, fn ($query, $value) => $query->where('category_id', $value))
            ->when($filters['upkp_level_id'] ?? null, fn ($query, $value) => $query->where('upkp_level_id', $value))
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['institution'] ?? null, fn ($query, $value) => $query->whereHas('participant.participantProfile', fn ($profile) => $profile
                ->whereHas('institution', fn ($institution) => $institution->where('name', 'like', '%'.$value.'%'))
                ->orWhere('outside_institution_name', 'like', '%'.$value.'%')))
            ->when($filters['submitted_from'] ?? null, fn ($query, $value) => $query->whereDate('submitted_at', '>=', $value))
            ->when($filters['submitted_until'] ?? null, fn ($query, $value) => $query->whereDate('submitted_at', '<=', $value))
            ->latest('submitted_at')
            ->paginate(25)->withQueryString();

        return view('admin.applications.index', [
            'applications' => $applications,
            'periods' => RegistrationPeriod::query()->latest('opens_at')->get(),
            'categories' => ExamCategory::query()->orderBy('sort_order')->get(),
            'levels' => UpkpLevel::query()->orderBy('sort_order')->get(),
            'statuses' => ApplicationStatus::cases(),
        ]);
    }

    public function review(Registration $registration): View
    {
        $registration->load(['period', 'category', 'upkpLevel', 'participant', 'submissions.verificationItems', 'statusHistories.actor']);
        $submission = $this->latestSubmission($registration);

        return view('admin.applications.review', compact('registration', 'submission'));
    }

    public function start(Registration $registration, ApplicationStateMachine $machine, Request $request): RedirectResponse
    {
        $machine->transition($registration, ApplicationStatus::UnderReview, $request->user());

        return $this->backWith('Verifikasi pengajuan telah dimulai.');
    }

    public function saveItem(SaveVerificationItemRequest $request, Registration $registration): RedirectResponse
    {
        DB::transaction(function () use ($request, $registration): void {
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);

            if ($locked->status !== ApplicationStatus::UnderReview) {
                throw ValidationException::withMessages(['status' => 'Item hanya dapat dinilai saat verifikasi berlangsung.']);
            }

            $submission = $this->latestSubmission($locked, lock: true);
            $snapshotKey = $request->validated('snapshot_key');
            $snapshot = collect($submission->requirement_snapshot)->firstWhere('code', $snapshotKey);

            if (str_starts_with($snapshotKey, 'profile:')) {
                $field = str($snapshotKey)->after('profile:')->toString();
                $snapshot = array_key_exists($field, $submission->profile_snapshot)
                    ? ['code' => $snapshotKey, 'condition' => 'always', 'document_upload_id' => null]
                    : null;
            }

            if (! is_array($snapshot)) {
                throw ValidationException::withMessages(['snapshot_key' => 'Persyaratan tidak ditemukan pada snapshot submission.']);
            }

            $result = VerificationResult::from($request->validated('result'));

            if ($result === VerificationResult::NotApplicable && ($snapshot['condition'] ?? 'always') === 'always') {
                throw ValidationException::withMessages(['result' => 'Tidak Berlaku hanya dapat digunakan untuk persyaratan kondisional.']);
            }

            $submission->verificationItems()->updateOrCreate(
                ['requirement_snapshot_key' => $snapshot['code']],
                [
                    'document_upload_id' => $snapshot['document_upload_id'] ?? null,
                    'result' => $result,
                    'note' => $request->validated('note'),
                    'administrator_id' => $request->user()->id,
                    'verified_at' => now(),
                ],
            );
        }, 3);

        return $this->backWith('Hasil pemeriksaan item berhasil disimpan.');
    }

    public function requestRevision(FinalizeVerificationRequest $request, Registration $registration, ApplicationStateMachine $machine): RedirectResponse
    {
        DB::transaction(function () use ($request, $registration, $machine): void {
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            $submission = $this->latestSubmission($locked, lock: true);

            if (! $submission->verificationItems()->where('result', VerificationResult::RevisionRequired)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['status' => 'Tandai minimal satu item sebagai Perlu Perbaikan.']);
            }

            $machine->transition($locked, ApplicationStatus::RevisionRequired, $request->user(), $request->validated('reason'));
        }, 3);

        return $this->backWith('Permintaan perbaikan telah dikirim kepada peserta.');
    }

    public function verify(FinalizeVerificationRequest $request, Registration $registration, ApplicationStateMachine $machine): RedirectResponse
    {
        DB::transaction(function () use ($request, $registration, $machine): void {
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            $submission = $this->latestSubmission($locked, lock: true);
            $items = $submission->verificationItems()->lockForUpdate()->get()->keyBy('requirement_snapshot_key');
            $hasRevision = $items->contains(fn ($item): bool => $item->result === VerificationResult::RevisionRequired);
            $incomplete = $hasRevision || collect($submission->requirement_snapshot)
                ->filter(fn (array $snapshot): bool => (bool) ($snapshot['is_required'] ?? false))
                ->contains(function (array $snapshot) use ($items): bool {
                    $item = $items->get($snapshot['code']);

                    return ! $item
                        || ($item->result !== VerificationResult::Compliant
                            && ! ($item->result === VerificationResult::NotApplicable && ($snapshot['condition'] ?? 'always') !== 'always'));
                });

            if ($incomplete) {
                throw ValidationException::withMessages(['status' => 'Semua persyaratan wajib harus dinilai Sesuai sebelum verifikasi diselesaikan.']);
            }

            $machine->transition($locked, ApplicationStatus::Verified, $request->user());
        }, 3);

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

    private function latestSubmission(Registration $registration, bool $lock = false): RegistrationSubmission
    {
        $query = $registration->submissions()->latest('sequence');

        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    private function backWith(string $message): RedirectResponse
    {
        return back()->with('status', $message);
    }
}
