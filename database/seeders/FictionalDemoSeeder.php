<?php

namespace Database\Seeders;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\UpkpLevel;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Database\Seeder;

class FictionalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $period = RegistrationPeriod::where('name', 'Periode Demo Skripsi')->firstOrFail();
        $institution = Institution::where('name', 'Pemerintah Kabupaten Sorong')->firstOrFail();
        $workUnit = WorkUnit::where('institution_id', $institution->id)->firstOrFail();
        $categories = ExamCategory::whereIn('code', ['ud-i', 'ud-ii', 'upkp'])->get()->keyBy('code');
        $s1 = UpkpLevel::where('code', 's1')->firstOrFail();
        $admin = User::whereNotNull('username')->firstOrFail();
        $statuses = ApplicationStatus::cases();

        foreach ($statuses as $index => $status) {
            $number = $index + 1;
            $nip = '990000000000000'.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
            $user = User::updateOrCreate(['nip' => $nip], ['name' => "Peserta Fiktif {$number}, S.E.", 'username' => null, 'password' => env('DEMO_PARTICIPANT_PASSWORD', 'DemoPeserta!123'), 'role' => UserRole::Participant, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
            $user->participantProfile()->updateOrCreate([], ['full_name' => "Peserta Fiktif {$number}", 'title' => 'S.E.', 'birth_place' => 'Tempat Fiktif', 'birth_date' => '1990-01-01', 'last_education' => 'S-1', 'rank' => 'Penata Muda', 'grade' => 'III/a', 'rank_decree_number' => "SK-FIKTIF-{$number}", 'rank_decree_date' => '2020-01-01', 'rank_tmt' => '2020-02-01', 'rank_decree_signatory' => 'Pejabat Fiktif', 'position' => 'Analis Fiktif', 'holds_position' => true, 'position_tmt' => '2021-01-01', 'echelon' => 'IV/a', 'origin_type' => 'sorong', 'institution_id' => $institution->id, 'work_unit_id' => $workUnit->id, 'outside_institution_name' => null, 'outside_work_unit_name' => null, 'whatsapp' => '080000000'.str_pad((string) $number, 3, '0', STR_PAD_LEFT), 'is_newly_transferred' => false]);
            $categoryCode = $index % 3 === 0 ? 'upkp' : ($index % 2 === 0 ? 'ud-ii' : 'ud-i');
            $registration = Registration::updateOrCreate(['participant_id' => $user->id, 'period_id' => $period->id], ['category_id' => $categories[$categoryCode]->id, 'upkp_level_id' => $categoryCode === 'upkp' ? $s1->id : null, 'status' => $status, 'code' => $status === ApplicationStatus::Draft ? null : sprintf('DEMO-2026-%04d', $number), 'code_sequence' => $status === ApplicationStatus::Draft ? null : $number, 'draft_data' => [], 'submitted_at' => $status === ApplicationStatus::Draft ? null : now()->subDays(8 - $number)]);

            if ($status !== ApplicationStatus::Draft) {
                $profile = $user->participantProfile()->with(['user', 'institution', 'workUnit'])->firstOrFail();
                $registration->submissions()->firstOrCreate(['sequence' => 1], [
                    'idempotency_key' => hash('sha256', "demo-submission-{$number}"),
                    'profile_snapshot' => $profile->snapshot(),
                    'application_snapshot' => [
                        'period_id' => $period->id, 'period_name' => $period->name,
                        'category_id' => $categories[$categoryCode]->id, 'category_code' => $categoryCode,
                        'category_name' => $categories[$categoryCode]->name,
                        'upkp_level_id' => $categoryCode === 'upkp' ? $s1->id : null,
                        'upkp_level_code' => $categoryCode === 'upkp' ? $s1->code : null,
                        'upkp_level_name' => $categoryCode === 'upkp' ? $s1->name : null,
                        'category_data' => [], 'outside_warning_confirmed' => false,
                    ],
                    'requirement_snapshot' => [], 'declaration_version' => 'demo-truth-v1',
                    'declaration_accepted_at' => $registration->submitted_at, 'submitted_at' => $registration->submitted_at,
                    'submitted_by' => $user->id,
                ]);
                $registration->statusHistories()->firstOrCreate(['to_status' => $status->value], [
                    'from_status' => ApplicationStatus::Draft, 'actor_id' => $status === ApplicationStatus::Submitted ? $user->id : $admin->id,
                    'reason' => in_array($status, [ApplicationStatus::RevisionRequired, ApplicationStatus::Ineligible, ApplicationStatus::Cancelled], true) ? 'Keterangan fiktif untuk demonstrasi.' : null,
                    'changed_at' => $registration->submitted_at,
                ]);
            }
        }
    }
}
