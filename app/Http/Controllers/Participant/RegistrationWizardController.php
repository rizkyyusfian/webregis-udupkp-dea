<?php

namespace App\Http\Controllers\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\RequirementResolver;
use App\Domain\Applications\Services\SubmissionService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\SaveRegistrationDraftRequest;
use App\Http\Requests\Participant\SubmitRegistrationRequest;
use App\Models\DocumentUpload;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\UpkpLevel;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class RegistrationWizardController extends Controller
{
    public function create(RequirementResolver $resolver): View|RedirectResponse
    {
        $participant = request()->user();
        $period = RegistrationPeriod::active()->first();
        $registration = $period
            ? Registration::query()->where('participant_id', $participant->id)->where('period_id', $period->id)->whereNotNull('active_slot')->first()
            : null;

        if ($registration && $registration->status !== ApplicationStatus::Draft) {
            return redirect()->route('participant.registrations.show', $registration);
        }

        $requirements = collect();
        $documents = collect();

        if ($registration) {
            $registration->load('participant.participantProfile');
            if ($registration->participant->participantProfile) {
                $requirements = $resolver->forApplication($registration);
                $documents = DocumentUpload::latest()
                    ->where('owner_id', $participant->id)
                    ->whereIn('period_requirement_id', $requirements->pluck('id'))
                    ->get()->keyBy('period_requirement_id');
            }
        }

        return view('participant.registrations.wizard', [
            'period' => $period,
            'registration' => $registration,
            'categories' => ExamCategory::active()->orderBy('sort_order')->get(),
            'levels' => UpkpLevel::active()->orderBy('sort_order')->get(),
            'requirements' => $requirements,
            'documents' => $documents,
            'requestToken' => (string) Str::uuid(),
        ]);
    }

    public function storeDraft(SaveRegistrationDraftRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $registration = DB::transaction(function () use ($request, $validated): Registration {
            $participant = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $registration = Registration::query()
                ->where('participant_id', $participant->id)
                ->where('period_id', $validated['period_id'])
                ->whereNotNull('active_slot')
                ->lockForUpdate()
                ->first();

            if ($registration && $registration->status !== ApplicationStatus::Draft) {
                throw ValidationException::withMessages(['registration' => 'Pengajuan pada periode ini sudah dikirim.']);
            }

            $attributes = [
                'period_id' => $validated['period_id'],
                'category_id' => $validated['category_id'],
                'upkp_level_id' => $validated['upkp_level_id'] ?? null,
                'draft_data' => $validated['category_data'] ?? [],
                'outside_warning_confirmed' => $validated['outside_warning_confirmed'],
            ];

            if ($registration) {
                $registration->update($attributes);

                return $registration;
            }

            return $participant->registrations()->create([...$attributes, 'status' => ApplicationStatus::Draft]);
        }, 3);

        if ($request->expectsJson()) {
            return response()->json([
                'registration_id' => $registration->id,
                'saved_at' => $registration->updated_at->toIso8601String(),
                'submit_url' => route('participant.registrations.submit', $registration),
            ]);
        }

        return redirect()->route('participant.registrations.create')->with('status', 'Draf registrasi berhasil disimpan.');
    }

    public function submit(SubmitRegistrationRequest $request, Registration $registration, SubmissionService $service): RedirectResponse
    {
        $service->submit(
            $registration,
            $request->user(),
            $request->validated('declaration_version'),
            $request->validated('request_token'),
        );

        return redirect()->route('participant.registrations.show', $registration)->with('status', 'Pengajuan berhasil dikirim.');
    }

    public function show(Registration $registration): View
    {
        abort_unless($registration->participant_id === request()->user()->id, 403);

        return view('participant.registrations.show', [
            'registration' => $registration->load(['period', 'category', 'upkpLevel', 'submissions', 'statusHistories.actor']),
        ]);
    }
}
