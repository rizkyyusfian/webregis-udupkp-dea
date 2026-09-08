<?php

namespace App\Http\Controllers\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\EligibilityEvaluator;
use App\Domain\Applications\Services\EligibilityFingerprint;
use App\Domain\Applications\Services\RequirementResolver;
use App\Domain\Applications\Services\SubmissionService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\CheckRegistrationEligibilityRequest;
use App\Http\Requests\Participant\SubmitRegistrationRequest;
use App\Models\DocumentUpload;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\ParticipantProfile;
use App\Models\RankGrade;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\UpkpLevel;
use App\Models\User;
use App\Models\WorkUnit;
use App\Support\DisplayName;
use Carbon\CarbonImmutable;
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
        $eligibilityIsCurrent = false;

        if ($registration) {
            $registration->load(['participant.participantProfile', 'category', 'upkpLevel']);
            if ($registration->participant->participantProfile) {
                $fingerprint = app(EligibilityFingerprint::class)->for($registration->participant->participantProfile, $registration);
                $eligibilityIsCurrent = (bool) data_get($registration->eligibility_result, 'eligible')
                    && hash_equals((string) $registration->eligibility_fingerprint, $fingerprint);

                if ($eligibilityIsCurrent) {
                    $requirements = $resolver->forApplication($registration);
                    $documents = DocumentUpload::query()
                        ->where('owner_id', $participant->id)
                        ->whereIn('period_requirement_id', $requirements->pluck('id'))
                        ->where('is_latest', true)
                        ->get()->keyBy('period_requirement_id');
                }
            }
        }

        $institutions = Institution::active()
            ->where('name', 'Pemerintah Kabupaten Sorong')
            ->orderBy('name')->get();

        return view('participant.registrations.wizard', [
            'period' => $period,
            'registration' => $registration,
            'profile' => $participant->participantProfile,
            'categories' => ExamCategory::active()->orderBy('sort_order')->get(),
            'institutions' => $institutions,
            'workUnits' => WorkUnit::active()->whereIn('institution_id', $institutions->pluck('id'))->orderBy('name')->get(),
            'rankGrades' => RankGrade::active()->orderBy('sort_order')->get(),
            'echelons' => Echelon::active()->orderBy('sort_order')->get(),
            'educationLevels' => EducationLevel::active()->orderBy('sort_order')->get(),
            'requirements' => $requirements,
            'documents' => $documents,
            'eligibilityIsCurrent' => $eligibilityIsCurrent,
            'requestToken' => (string) Str::uuid(),
        ]);
    }

    public function check(
        CheckRegistrationEligibilityRequest $request,
        EligibilityEvaluator $evaluator,
        EligibilityFingerprint $fingerprint,
    ): RedirectResponse
    {
        $profileData = array_intersect_key($request->normalized(), array_flip(ParticipantProfile::PROFILE_FIELDS));
        $validated = $request->validated();
        $registration = DB::transaction(function () use ($request, $validated, $profileData, $evaluator, $fingerprint): Registration {
            $participant = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $period = RegistrationPeriod::query()->active()->lockForUpdate()->findOrFail($validated['period_id']);
            $registration = Registration::query()
                ->where('participant_id', $participant->id)
                ->where('period_id', $period->id)
                ->whereNotNull('active_slot')
                ->lockForUpdate()
                ->first();

            if ($registration && $registration->status !== ApplicationStatus::Draft) {
                throw ValidationException::withMessages(['registration' => 'Pengajuan pada periode ini sudah dikirim.']);
            }

            $category = ExamCategory::query()->active()->findOrFail($validated['category_id']);
            $profile = $participant->participantProfile()->updateOrCreate([], $profileData);
            $participant->update(['name' => DisplayName::combine($profileData['full_name'], $profileData['title'])]);
            $paperTitle = filled(data_get($validated, 'category_data.paper_title'))
                ? trim((string) data_get($validated, 'category_data.paper_title'))
                : null;
            $degreeMatchesPosition = array_key_exists('degree_matches_position', $validated)
                ? (bool) $validated['degree_matches_position']
                : null;
            $result = $evaluator->evaluate(
                $profile->fresh(['educationLevel', 'rankGrade', 'echelonReference']),
                $category,
                $paperTitle,
                $degreeMatchesPosition,
                CarbonImmutable::now('Asia/Jayapura'),
            );
            $upkpLevelId = $result->upkpLevelCode
                ? UpkpLevel::query()->active()->where('code', $result->upkpLevelCode)->value('id')
                : null;

            $attributes = [
                'period_id' => $period->id,
                'category_id' => $category->id,
                'upkp_level_id' => $upkpLevelId,
                'draft_data' => $result->requiresPaper ? ['paper_title' => $paperTitle] : [],
                'outside_warning_confirmed' => false,
                'degree_matches_position' => $degreeMatchesPosition,
                'eligibility_result' => $result->toArray(),
                'eligibility_checked_at' => $result->evaluatedAt,
            ];

            if ($registration) {
                $registration->update($attributes);
            } else {
                $registration = $participant->registrations()->create([...$attributes, 'status' => ApplicationStatus::Draft]);
            }

            $registration->refresh();
            $profile->refresh();
            $registration->update([
                'eligibility_fingerprint' => $fingerprint->for($profile, $registration),
            ]);

            return $registration->fresh();
        }, 3);

        $message = data_get($registration->eligibility_result, 'eligible')
            ? 'Data memenuhi syarat. Silakan lengkapi dokumen.'
            : 'Data belum memenuhi syarat. Periksa alasan yang ditampilkan.';

        return redirect()->to(route('participant.registrations.create').'#kelayakan')
            ->with('status', $message)
            ->with('show_eligibility_modal', ! data_get($registration->eligibility_result, 'eligible'));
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
