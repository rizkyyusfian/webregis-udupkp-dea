<?php

namespace App\Http\Controllers\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\EligibilityFingerprint;
use App\Domain\Applications\Services\RequirementResolver;
use App\Domain\Documents\Services\PrivateUploadService;
use App\Http\Controllers\Controller;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DocumentUploadController extends Controller
{
    public function store(
        Request $request,
        PeriodRequirement $periodRequirement,
        PrivateUploadService $service,
        RequirementResolver $resolver,
        EligibilityFingerprint $fingerprint,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'document' => ['required', 'file'],
        ]);

        $registration = Registration::query()
            ->where('participant_id', $request->user()->id)
            ->where('period_id', $periodRequirement->period_id)
            ->where('status', ApplicationStatus::Draft->value)
            ->whereNotNull('active_slot')
            ->with(['participant.participantProfile', 'category', 'upkpLevel'])
            ->first();
        $profile = $registration?->participant?->participantProfile;

        if (! $registration || ! $profile || ! $registration->hasCurrentEligibility($fingerprint->for($profile, $registration))) {
            return back()->withErrors(['document' => 'Periksa kembali kelayakan sebelum mengunggah dokumen.']);
        }

        if (! $resolver->forApplication($registration)->contains('id', $periodRequirement->id)) {
            abort(403);
        }

        $service->store($request->user(), $periodRequirement, $validated['document']);

        return back()->with('status', 'Berkas berhasil disimpan secara privat.');
    }
}
