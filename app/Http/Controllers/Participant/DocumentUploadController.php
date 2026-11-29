<?php

namespace App\Http\Controllers\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\EligibilityFingerprint;
use App\Domain\Applications\Services\RequirementResolver;
use App\Domain\Documents\Services\PrivateUploadService;
use App\Http\Controllers\Controller;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class DocumentUploadController extends Controller
{
    public function store(
        Request $request,
        PeriodRequirement $periodRequirement,
        PrivateUploadService $service,
        RequirementResolver $resolver,
        EligibilityFingerprint $fingerprint,
    ): RedirectResponse|JsonResponse {
        $returnUrl = route('participant.pendaftaran.create').'#upload-row-'.$periodRequirement->id;
        try {
            $validated = $request->validate([
                'document' => ['required', 'file'],
            ]);

            $registration = Registration::query()
                ->where('peserta_id', $request->user()->id)
                ->where('periode_id', $periodRequirement->periode_id)
                ->where('status', ApplicationStatus::Draft->value)
                ->whereNotNull('slot_aktif')
                ->with(['participant.participantProfile', 'category', 'upkpLevel'])
                ->first();
            $profile = $registration?->participant?->participantProfile;

            if (! $registration || ! $profile || ! $registration->hasCurrentEligibility($fingerprint->for($profile, $registration))) {
                throw ValidationException::withMessages(['document' => 'Periksa kembali kelayakan sebelum mengunggah dokumen.']);
            }

            if (! $resolver->forApplication($registration)->contains('id', $periodRequirement->id)) {
                abort(403);
            }

            $document = $service->store($request->user(), $periodRequirement, $validated['document']);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return redirect()->to($returnUrl)->withErrors($exception->errors())
                ->with('upload_error_requirement', $periodRequirement->id);
        }

        if ($request->expectsJson()) {
            return response()->json(['document' => [
                'name' => $document->nama_asli, 'version' => $document->versi,
                'preview_url' => $document->canPreview() ? route('documents.preview', $document) : null,
                'download_url' => route('documents.show', $document),
            ]]);
        }

        return redirect()->to($returnUrl)->with('status', 'Berkas berhasil disimpan secara privat.')
            ->with('upload_success_requirement', $periodRequirement->id);
    }
}
