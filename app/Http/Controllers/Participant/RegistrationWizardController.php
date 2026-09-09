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
            ? Registration::query()->where('peserta_id', $participant->id)->where('periode_id', $period->id)->whereNotNull('slot_aktif')->first()
            : null;

        if ($registration && $registration->status !== ApplicationStatus::Draft) {
            return redirect()->route('participant.pendaftaran.show', $registration);
        }

        $persyaratan = collect();
        $documents = collect();
        $eligibilityIsCurrent = false;

        if ($registration) {
            $registration->load(['participant.participantProfile', 'category', 'upkpLevel']);
            if ($registration->participant->participantProfile) {
                $fingerprint = app(EligibilityFingerprint::class)->for($registration->participant->participantProfile, $registration);
                $eligibilityIsCurrent = (bool) data_get($registration->hasil_kelayakan, 'eligible')
                    && hash_equals((string) $registration->sidik_kelayakan, $fingerprint);

                if ($eligibilityIsCurrent) {
                    $persyaratan = $resolver->forApplication($registration);
                    $documents = DocumentUpload::query()
                        ->where('pemilik_id', $participant->id)
                        ->whereIn('persyaratan_periode_id', $persyaratan->pluck('id'))
                        ->where('terbaru', true)
                        ->get()->keyBy('persyaratan_periode_id');
                }
            }
        }

        $instansi = Institution::active()
            ->where('nama', 'Pemerintah Kabupaten Sorong')
            ->orderBy('nama')->get();

        return view('participant.registrations.wizard', [
            'period' => $period,
            'registration' => $registration,
            'profile' => $participant->participantProfile,
            'categories' => ExamCategory::active()->orderBy('urutan')->get(),
            'instansi' => $instansi,
            'workUnits' => WorkUnit::active()->whereIn('instansi_id', $instansi->pluck('id'))->orderBy('nama')->get(),
            'rankGrades' => RankGrade::active()->orderBy('urutan')->get(),
            'eselon' => Echelon::active()->orderBy('urutan')->get(),
            'educationLevels' => EducationLevel::active()->orderBy('urutan')->get(),
            'persyaratan' => $persyaratan,
            'documents' => $documents,
            'eligibilityIsCurrent' => $eligibilityIsCurrent,
            'requestToken' => (string) Str::uuid(),
        ]);
    }

    public function check(
        CheckRegistrationEligibilityRequest $request,
        EligibilityEvaluator $evaluator,
        EligibilityFingerprint $fingerprint,
    ): RedirectResponse {
        $profileData = array_intersect_key($request->normalized(), array_flip(ParticipantProfile::PROFILE_FIELDS));
        $validated = $request->validated();
        $registration = DB::transaction(function () use ($request, $validated, $profileData, $evaluator, $fingerprint): Registration {
            $participant = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $period = RegistrationPeriod::query()->active()->lockForUpdate()->findOrFail($validated['periode_id']);
            $registration = Registration::query()
                ->where('peserta_id', $participant->id)
                ->where('periode_id', $period->id)
                ->whereNotNull('slot_aktif')
                ->lockForUpdate()
                ->first();

            if ($registration && $registration->status !== ApplicationStatus::Draft) {
                throw ValidationException::withMessages(['registration' => 'Pengajuan pada periode ini sudah dikirim.']);
            }

            $category = ExamCategory::query()->active()->findOrFail($validated['kategori_id']);
            $profile = $participant->participantProfile()->updateOrCreate([], $profileData);
            $participant->update(['name' => DisplayName::combine($profileData['nama_lengkap'], $profileData['gelar'])]);
            $paperTitle = filled(data_get($validated, 'category_data.paper_title'))
                ? trim((string) data_get($validated, 'category_data.paper_title'))
                : null;
            $degreeMatchesPosition = array_key_exists('pendidikan_sesuai_jabatan', $validated)
                ? (bool) $validated['pendidikan_sesuai_jabatan']
                : null;
            $result = $evaluator->evaluate(
                $profile->fresh(['educationLevel', 'rankGrade', 'echelonReference']),
                $category,
                $paperTitle,
                $degreeMatchesPosition,
                CarbonImmutable::now('Asia/Jayapura'),
            );
            $upkpLevelId = $result->upkpLevelCode
                ? UpkpLevel::query()->active()->where('kode', $result->upkpLevelCode)->value('id')
                : null;

            $attributes = [
                'periode_id' => $period->id,
                'kategori_id' => $category->id,
                'jenjang_upkp_id' => $upkpLevelId,
                'data_draf' => $result->requiresPaper ? ['paper_title' => $paperTitle] : [],
                'konfirmasi_peringatan_luar' => false,
                'pendidikan_sesuai_jabatan' => $degreeMatchesPosition,
                'hasil_kelayakan' => $result->toArray(),
                'kelayakan_diperiksa_pada' => $result->evaluatedAt,
            ];

            if ($registration) {
                $registration->update($attributes);
            } else {
                $registration = $participant->pendaftaran()->create([...$attributes, 'status' => ApplicationStatus::Draft]);
            }

            $registration->refresh();
            $profile->refresh();
            $registration->update([
                'sidik_kelayakan' => $fingerprint->for($profile, $registration),
            ]);

            return $registration->fresh();
        }, 3);

        $message = data_get($registration->hasil_kelayakan, 'eligible')
            ? 'Data memenuhi syarat. Silakan lengkapi dokumen.'
            : 'Data belum memenuhi syarat. Periksa alasan yang ditampilkan.';

        return redirect()->to(route('participant.pendaftaran.create').'#kelayakan')
            ->with('status', $message)
            ->with('show_eligibility_modal', ! data_get($registration->hasil_kelayakan, 'eligible'));
    }

    public function submit(SubmitRegistrationRequest $request, Registration $registration, SubmissionService $service): RedirectResponse
    {
        $service->submit(
            $registration,
            $request->user(),
            $request->validated('versi_pernyataan'),
            $request->validated('request_token'),
        );

        return redirect()->route('participant.pendaftaran.show', $registration)->with('status', 'Pengajuan berhasil dikirim.');
    }

    public function show(Registration $registration): View
    {
        abort_unless($registration->peserta_id === request()->user()->id, 403);

        return view('participant.registrations.show', [
            'registration' => $registration->load(['period', 'category', 'upkpLevel', 'submissions', 'statusHistories.actor']),
        ]);
    }
}
