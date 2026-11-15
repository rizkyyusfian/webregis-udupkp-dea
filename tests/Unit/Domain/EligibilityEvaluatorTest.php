<?php

namespace Tests\Unit\Domain;

use App\Domain\Applications\Services\EligibilityEvaluator;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\ParticipantProfile;
use App\Models\RankGrade;
use App\Models\User;
use App\Models\WorkUnit;
use Carbon\CarbonImmutable;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class EligibilityEvaluatorTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $asOf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceDataSeeder::class);
        $this->asOf = CarbonImmutable::parse('2026-09-08 12:00:00', 'Asia/Jayapura');
    }

    #[DataProvider('udOneCases')]
    public function test_ud_one_boundaries(string $grade, string $rankTmt, string $educationCode, bool $eligible): void
    {
        $result = $this->evaluate('ud-i', $grade, $rankTmt, $educationCode);
        self::assertSame($eligible, $result->eligible);
    }

    public static function udOneCases(): array
    {
        return [
            'one day short' => ['II/d', '2024-09-09', 'd-iii', false],
            'exact anniversary' => ['II/d', '2024-09-08', 'd-iii', true],
            'wrong grade below' => ['II/c', '2020-01-01', 'd-iii', false],
            'wrong grade above' => ['III/a', '2020-01-01', 'd-iii', false],
            'd-iv exemption' => ['II/d', '2020-01-01', 'd-iv', false],
            's-1 exemption' => ['II/d', '2020-01-01', 's-1', false],
        ];
    }

    public function test_ud_two_requires_structural_echelon_rank_tenure_education_and_paper_title(): void
    {
        $eligible = $this->evaluate('ud-ii', 'III/d', '2022-09-08', 's-1', true, 'IV.a', 'Makalah pelayanan publik');
        self::assertTrue($eligible->eligible);
        self::assertTrue($eligible->requiresPaper);

        self::assertFalse($this->evaluate('ud-ii', 'III/d', '2022-09-09', 's-1', true, 'IV.a', 'Makalah')->eligible);
        self::assertFalse($this->evaluate('ud-ii', 'III/d', '2020-01-01', 's-1', false, null, 'Makalah')->eligible);
        self::assertFalse($this->evaluate('ud-ii', 'III/d', '2020-01-01', 's-1', true, 'II.a', 'Makalah')->eligible);
        self::assertFalse($this->evaluate('ud-ii', 'III/c', '2020-01-01', 's-1', true, 'III.a', 'Makalah')->eligible);
        self::assertFalse($this->evaluate('ud-ii', 'III/d', '2020-01-01', 's-2', true, 'III.a', 'Makalah')->eligible);
        self::assertFalse($this->evaluate('ud-ii', 'III/d', '2020-01-01', 's-1', true, 'III.a', null)->eligible);
    }

    #[DataProvider('upkpCases')]
    public function test_upkp_derives_next_level_and_enforces_its_rank_ceiling(string $education, string $target, string $allowedGrade, string $tooHighGrade): void
    {
        $allowed = $this->evaluate('upkp', $allowedGrade, '2020-01-01', $education, false, null, $this->paperFor($education));
        self::assertTrue($allowed->eligible);
        self::assertSame($target, $allowed->upkpLevelCode);

        $tooHigh = $this->evaluate('upkp', $tooHighGrade, '2020-01-01', $education, false, null, $this->paperFor($education));
        self::assertFalse($tooHigh->eligible);
    }

    public static function upkpCases(): array
    {
        return [
            ['sltp', 'slta', 'I/d', 'II/a'],
            ['slta', 'd-i', 'I/d', 'II/a'],
            ['d-i', 'd-ii', 'II/a', 'II/b'],
            ['d-ii', 'd-iii', 'II/b', 'II/c'],
            ['d-iii', 'd-iv', 'II/d', 'III/a'],
            ['d-iv', 's-2', 'III/a', 'III/b'],
            ['s-1', 's-2', 'III/a', 'III/b'],
            ['s-2', 's-3', 'III/b', 'III/c'],
        ];
    }

    public function test_upkp_s_three_has_no_following_level(): void
    {
        $result = $this->evaluate('upkp', 'III/b', '2020-01-01', 's-3', false);

        self::assertFalse($result->eligible);
        self::assertNull($result->upkpLevelCode);
    }

    public function test_upkp_d_iv_or_s_one_target_position_holder_declares_degree_relevance(): void
    {
        self::assertFalse($this->evaluate('upkp', 'II/d', '2020-01-01', 'd-iii', true, 'IV.a', 'Makalah', false)->eligible);
        self::assertTrue($this->evaluate('upkp', 'II/d', '2020-01-01', 'd-iii', true, 'IV.a', 'Makalah', true)->eligible);
    }

    private function evaluate(
        string $categoryCode,
        string $grade,
        string $rankTmt,
        string $educationCode,
        bool $holdsPosition = false,
        ?string $echelonCode = null,
        ?string $paperTitle = null,
        ?bool $degreeMatchesPosition = null,
    ) {
        $user = User::factory()->participant()->create();
        $education = EducationLevel::query()->where('kode', $educationCode)->firstOrFail();
        $rank = RankGrade::query()->where('golongan', $grade)->firstOrFail();
        $institution = Institution::query()->where('nama', 'Pemerintah Kabupaten Sorong')->firstOrFail();
        $workUnit = WorkUnit::query()->where('instansi_id', $institution->id)->firstOrFail();
        $echelon = $echelonCode ? Echelon::query()->where('kode', $echelonCode)->firstOrFail() : null;
        $profile = ParticipantProfile::factory()->for($user, 'user')->create([
            'jenjang_pendidikan_id' => $education->id,
            'pendidikan_terakhir' => $education->nama,
            'pangkat_golongan_id' => $rank->id,
            'pangkat' => $rank->nama,
            'golongan' => $rank->golongan,
            'tmt_pangkat' => $rankTmt,
            'menduduki_jabatan' => $holdsPosition,
            'eselon_id' => $echelon?->id,
            'eselon' => $echelon?->kode,
            'instansi_id' => $institution->id,
            'unit_kerja_id' => $workUnit->id,
        ]);
        $category = ExamCategory::query()->where('kode', $categoryCode)->firstOrFail();

        return app(EligibilityEvaluator::class)->evaluate(
            $profile,
            $category,
            $paperTitle,
            $degreeMatchesPosition,
            $this->asOf,
        );
    }

    private function paperFor(string $educationCode): ?string
    {
        $target = EligibilityEvaluator::UPKP_BY_EDUCATION[$educationCode]['level'] ?? null;

        return in_array($target, ['s-1', 's-2', 's-3'], true) ? 'Makalah UPKP' : null;
    }
}
