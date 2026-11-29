<?php

namespace App\Http\Controllers\Participant;

use App\Domain\Applications\Services\RevisionScope;
use App\Domain\Applications\Services\SubmissionService;
use App\Domain\Documents\Services\PrivateUploadService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\SubmitRevisionRequest;
use App\Models\DocumentUpload;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\RankGrade;
use App\Models\Registration;
use App\Models\WorkUnit;
use App\Support\DisplayName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class RegistrationRevisionController extends Controller
{
    public function edit(SubmitRevisionRequest $request, Registration $registration, RevisionScope $scopeService): View
    {
        $scope = $scopeService->for($registration);
        $periodRequirementIds = $scope['documents']->pluck('snapshot.persyaratan_periode_id');
        $instansi = Institution::active()
            ->where('nama', 'Pemerintah Kabupaten Sorong')
            ->orderBy('nama')->get();

        return view('participant.registrations.revision', [
            'registration' => $registration->load(['period', 'participant.participantProfile']),
            'scope' => $scope,
            'documentHistory' => DocumentUpload::query()
                ->where('pemilik_id', $request->user()->id)
                ->whereIn('persyaratan_periode_id', $periodRequirementIds)
                ->orderByDesc('versi')->get()->groupBy('persyaratan_periode_id'),
            'instansi' => $instansi,
            'workUnits' => WorkUnit::active()
                ->whereIn('instansi_id', $instansi->pluck('id'))
                ->orderBy('nama')->get(),
            'rankGrades' => RankGrade::active()->orderBy('urutan')->get(),
            'eselon' => Echelon::active()->orderBy('urutan')->get(),
            'educationLevels' => EducationLevel::active()->orderBy('urutan')->get(),
        ]);
    }

    public function update(SubmitRevisionRequest $request, Registration $registration): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $user = $request->user();
            $profile = $user->participantProfile()->lockForUpdate()->firstOrFail();
            $profile->update($request->revisionData());
            $profile->refresh();
            $user->update(['name' => DisplayName::combine($profile->nama_lengkap, $profile->gelar)]);
        });

        return back()->with('status', 'Data profil berhasil diperbarui.');
    }

    public function uploadDocument(SubmitRevisionRequest $request, Registration $registration, string $snapshotKey, PrivateUploadService $service): RedirectResponse|JsonResponse
    {
        $returnUrl = route('participant.revisions.edit', $registration).'#revision-upload-'.rawurlencode($snapshotKey);
        try {
            $document = $service->storeRevision($request->user(), $registration, $snapshotKey, $request->validated('document'));
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return redirect()->to($returnUrl)->withErrors($exception->errors())->with('upload_error_snapshot', $snapshotKey);
        }
        if ($request->expectsJson()) {
            return response()->json(['document' => [
                'name' => $document->nama_asli, 'version' => $document->versi,
                'preview_url' => $document->canPreview() ? route('documents.preview', $document) : null,
                'download_url' => route('documents.show', $document),
            ]]);
        }

        return redirect()->to($returnUrl)->with('status', 'Dokumen pengganti berhasil diunggah sebagai versi baru.')
            ->with('upload_success_snapshot', $snapshotKey);
    }

    public function submit(SubmitRevisionRequest $request, Registration $registration, SubmissionService $service): RedirectResponse
    {
        $service->resubmit($registration, $request->user());

        return redirect()->route('participant.pendaftaran.show', $registration)->with('status', 'Perbaikan berhasil dikirim kembali.');
    }
}
