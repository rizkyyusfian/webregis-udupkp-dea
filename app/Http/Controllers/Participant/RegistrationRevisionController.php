<?php

namespace App\Http\Controllers\Participant;

use App\Domain\Applications\Services\RevisionScope;
use App\Domain\Applications\Services\SubmissionService;
use App\Domain\Documents\Services\PrivateUploadService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\SubmitRevisionRequest;
use App\Models\DocumentUpload;
use App\Models\Institution;
use App\Models\Registration;
use App\Models\WorkUnit;
use App\Support\DisplayName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class RegistrationRevisionController extends Controller
{
    public function edit(SubmitRevisionRequest $request, Registration $registration, RevisionScope $scopeService): View
    {
        $scope = $scopeService->for($registration);
        $periodRequirementIds = $scope['documents']->pluck('snapshot.period_requirement_id');

        return view('participant.registrations.revision', [
            'registration' => $registration->load(['period', 'participant.participantProfile']),
            'scope' => $scope,
            'documentHistory' => DocumentUpload::query()
                ->where('owner_id', $request->user()->id)
                ->whereIn('period_requirement_id', $periodRequirementIds)
                ->orderByDesc('version')->get()->groupBy('period_requirement_id'),
            'institutions' => Institution::active()->orderBy('name')->get(),
            'workUnits' => WorkUnit::active()->orderBy('name')->get(),
        ]);
    }

    public function update(SubmitRevisionRequest $request, Registration $registration): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $user = $request->user();
            $profile = $user->participantProfile()->lockForUpdate()->firstOrFail();
            $profile->update($request->revisionData());
            $profile->refresh();
            $user->update(['name' => DisplayName::combine($profile->full_name, $profile->title)]);
        });

        return back()->with('status', 'Bagian profil yang diminta berhasil diperbarui.');
    }

    public function uploadDocument(SubmitRevisionRequest $request, Registration $registration, string $snapshotKey, PrivateUploadService $service): RedirectResponse
    {
        $service->storeRevision($request->user(), $registration, $snapshotKey, $request->validated('document'));

        return back()->with('status', 'Dokumen pengganti berhasil diunggah sebagai versi baru.');
    }

    public function submit(SubmitRevisionRequest $request, Registration $registration, SubmissionService $service): RedirectResponse
    {
        $service->resubmit($registration, $request->user());

        return redirect()->route('participant.registrations.show', $registration)->with('status', 'Perbaikan berhasil dikirim kembali.');
    }
}
