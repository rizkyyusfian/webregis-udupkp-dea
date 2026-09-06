<?php

namespace Tests\Unit\Domain;

use App\Domain\Applications\Enums\RequirementCondition;
use App\Domain\Applications\Services\RequirementResolver;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
use App\Models\UpkpLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RequirementResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_outside_upkp_s1_receives_all_matching_requirements_in_order(): void
    {
        [$period, $upkp, $s1] = $this->baseReferences();
        $expected = ['rank_decree', 'photo', 'biodata', 'diploma', 'transcript', 'study_recommendation', 'pddikti', 'paper', 'anjab', 'abk', 'rpjmd'];

        foreach ($expected as $index => $code) {
            $condition = in_array($code, ['anjab', 'abk', 'rpjmd'], true)
                ? RequirementCondition::OutsideInstitution
                : RequirementCondition::Always;
            $category = in_array($code, ['diploma', 'transcript', 'study_recommendation', 'pddikti', 'paper'], true) ? $upkp : null;
            $level = $code === 'paper' ? $s1 : null;
            $this->apply($period, $code, $index + 1, $condition, $category, $level);
        }

        $resolved = app(RequirementResolver::class)->forApplication(
            $this->registration($period, $upkp, $s1, outside: true),
        );

        self::assertSame($expected, $resolved->pluck('requirement.code')->all());
        self::assertNotContains('distance_learning_permit', $resolved->pluck('requirement.code')->all());
        self::assertNotContains('mou', $resolved->pluck('requirement.code')->all());
    }

    public function test_ud_categories_and_conditional_requirements_resolve_independently(): void
    {
        $period = RegistrationPeriod::factory()->create();
        $udOne = ExamCategory::factory()->create(['code' => 'ud-i', 'name' => ExamCategory::DEFINITIONS['ud-i']]);
        $udTwo = ExamCategory::factory()->create(['code' => 'ud-ii', 'name' => ExamCategory::DEFINITIONS['ud-ii']]);

        $this->apply($period, 'rank_decree', 1);
        $this->apply($period, 'appointment_decree', 2, RequirementCondition::HoldsPosition);
        $this->apply($period, 'transfer_decree', 3, RequirementCondition::NewlyTransferred);
        $this->apply($period, 'paper', 4, RequirementCondition::Always, $udTwo);

        $udOneResult = app(RequirementResolver::class)->forApplication(
            $this->registration($period, $udOne, holdsPosition: false, newlyTransferred: false),
        );
        $udTwoResult = app(RequirementResolver::class)->forApplication(
            $this->registration($period, $udTwo, holdsPosition: true, newlyTransferred: true),
        );

        self::assertSame(['rank_decree'], $udOneResult->pluck('requirement.code')->all());
        self::assertSame(['rank_decree', 'appointment_decree', 'transfer_decree', 'paper'], $udTwoResult->pluck('requirement.code')->all());
    }

    public function test_inactive_definitions_and_applicabilities_are_excluded(): void
    {
        $period = RegistrationPeriod::factory()->create();
        $category = ExamCategory::factory()->create(['code' => 'ud-i']);
        $active = $this->apply($period, 'active_document', 1);
        $inactiveDefinition = $this->apply($period, 'inactive_definition', 2);
        $inactiveDefinition->requirement->update(['is_active' => false]);
        $inactiveApplicability = $this->apply($period, 'inactive_applicability', 3);
        $inactiveApplicability->update(['is_active' => false]);

        $resolved = app(RequirementResolver::class)->forApplication($this->registration($period, $category));

        self::assertSame([$active->id], $resolved->pluck('id')->all());
    }

    public function test_more_specific_rule_wins_without_duplicate_code(): void
    {
        $period = RegistrationPeriod::factory()->create();
        $category = ExamCategory::factory()->create(['code' => 'ud-i']);
        $requirement = Requirement::factory()->create(['code' => 'photo']);
        PeriodRequirement::factory()->create([
            'period_id' => $period->id,
            'requirement_id' => $requirement->id,
            'category_id' => null,
            'sort_order' => 50,
        ]);
        $specific = PeriodRequirement::factory()->create([
            'period_id' => $period->id,
            'requirement_id' => $requirement->id,
            'category_id' => $category->id,
            'sort_order' => 5,
        ]);

        $resolved = app(RequirementResolver::class)->forApplication($this->registration($period, $category));

        self::assertCount(1, $resolved);
        self::assertSame($specific->id, $resolved->first()->id);
    }

    /** @return array{RegistrationPeriod, ExamCategory, UpkpLevel} */
    private function baseReferences(): array
    {
        return [
            RegistrationPeriod::factory()->create(),
            ExamCategory::factory()->create(['code' => 'upkp', 'name' => ExamCategory::DEFINITIONS['upkp']]),
            UpkpLevel::factory()->create(['code' => 's1', 'name' => 'S-1']),
        ];
    }

    private function apply(
        RegistrationPeriod $period,
        string $code,
        int $order,
        RequirementCondition $condition = RequirementCondition::Always,
        ?ExamCategory $category = null,
        ?UpkpLevel $level = null,
    ): PeriodRequirement {
        $requirement = Requirement::factory()->create(['code' => $code, 'name' => str($code)->headline()->toString()]);

        return PeriodRequirement::factory()->create([
            'period_id' => $period->id,
            'category_id' => $category?->id,
            'upkp_level_id' => $level?->id,
            'requirement_id' => $requirement->id,
            'condition' => $condition,
            'sort_order' => $order,
        ]);
    }

    private function registration(
        RegistrationPeriod $period,
        ExamCategory $category,
        ?UpkpLevel $level = null,
        bool $outside = false,
        bool $holdsPosition = true,
        bool $newlyTransferred = false,
    ): Registration {
        $participant = User::factory()->participant()->create();
        $profileFactory = ParticipantProfile::factory()->for($participant, 'user')->state([
            'holds_position' => $holdsPosition,
            'is_newly_transferred' => $newlyTransferred,
        ]);
        $profile = $outside ? $profileFactory->outside()->create() : $profileFactory->create();
        $participant->setRelation('participantProfile', $profile);

        return (new Registration)->forceFill([
            'participant_id' => $participant->id,
            'period_id' => $period->id,
            'category_id' => $category->id,
            'upkp_level_id' => $level?->id,
        ])->setRelation('participant', $participant);
    }
}
