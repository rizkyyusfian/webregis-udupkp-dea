<?php

namespace App\Domain\Applications\Services;

use App\Domain\Applications\Data\EligibilityResult;
use App\Domain\Applications\Data\EligibilityRuleResult;
use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\RankGrade;
use Carbon\CarbonImmutable;

final class EligibilityEvaluator
{
    /** @var array<string, array{level: string, max_grade: string}> */
    public const UPKP_BY_EDUCATION = [
        'sltp' => ['level' => 'slta', 'max_grade' => 'I/d'],
        'slta' => ['level' => 'd-i', 'max_grade' => 'I/d'],
        'd-i' => ['level' => 'd-ii', 'max_grade' => 'II/a'],
        'd-ii' => ['level' => 'd-iii', 'max_grade' => 'II/b'],
        'd-iii' => ['level' => 'd-iv', 'max_grade' => 'II/d'],
        'd-iv' => ['level' => 's-2', 'max_grade' => 'III/a'],
        's-1' => ['level' => 's-2', 'max_grade' => 'III/a'],
        's-2' => ['level' => 's-3', 'max_grade' => 'III/b'],
    ];

    private const EDUCATION_ORDER = [
        'sltp' => 1, 'slta' => 2, 'd-i' => 3, 'd-ii' => 4, 'd-iii' => 5,
        'd-iv' => 6, 's-1' => 6, 's-2' => 7, 's-3' => 8,
    ];

    public function evaluate(
        ParticipantProfile $profile,
        ExamCategory $category,
        ?string $paperTitle,
        ?bool $degreeMatchesPosition,
        CarbonImmutable $asOf,
    ): EligibilityResult {
        $profile->loadMissing(['educationLevel', 'rankGrade', 'echelonReference']);
        $educationCode = $profile->educationLevel?->kode;
        $upkpLevelCode = $educationCode ? $this->deriveUpkpLevelCode($profile->educationLevel) : null;
        $requiresPaper = $category->kode === 'ud-ii'
            || ($category->kode === 'upkp' && in_array($upkpLevelCode, ['s-1', 's-2', 's-3'], true));

        $rules = match ($category->kode) {
            'ud-i' => $this->udOneRules($profile, $educationCode, $asOf),
            'ud-ii' => $this->udTwoRules($profile, $educationCode, $paperTitle, $asOf),
            'upkp' => $this->upkpRules($profile, $educationCode, $paperTitle, $degreeMatchesPosition),
            default => [new EligibilityRuleResult('category', false, 'Jenis ujian tidak dikenali.')],
        };

        return new EligibilityResult(
            eligible: collect($rules)->every(fn (EligibilityRuleResult $rule): bool => $rule->passed),
            categoryCode: $category->kode,
            upkpLevelCode: $category->kode === 'upkp' ? $upkpLevelCode : null,
            requiresPaper: $requiresPaper,
            rules: $rules,
            evaluatedAt: $asOf,
        );
    }

    public function deriveUpkpLevelCode(EducationLevel $education): ?string
    {
        return self::UPKP_BY_EDUCATION[$education->kode]['level'] ?? null;
    }

    /** @return list<EligibilityRuleResult> */
    private function udOneRules(ParticipantProfile $profile, ?string $educationCode, CarbonImmutable $asOf): array
    {
        $correctRank = $profile->rankGrade?->golongan === 'II/d';
        $enoughTenure = $profile->tmt_pangkat !== null
            && CarbonImmutable::instance($profile->tmt_pangkat)->addYears(2)->startOfDay()->lte($asOf->startOfDay());
        $educationEligible = (self::EDUCATION_ORDER[$educationCode] ?? PHP_INT_MAX) < self::EDUCATION_ORDER['d-iv'];

        return [
            new EligibilityRuleResult('rank_exact', $correctRank, $correctRank ? 'Pangkat II/d sesuai.' : 'UD I mensyaratkan pangkat Pengatur Tingkat I (II/d).'),
            new EligibilityRuleResult('rank_tenure', $enoughTenure, $enoughTenure ? 'Masa pangkat telah mencapai 2 tahun.' : 'TMT pangkat II/d harus telah mencapai minimal 2 tahun.'),
            new EligibilityRuleResult('education_exemption', $educationEligible, $educationEligible ? 'Pendidikan memenuhi ketentuan UD I.' : 'Peserta dengan pendidikan D-IV/S-1 atau lebih tinggi dibebaskan dari UD I.'),
        ];
    }

    /** @return list<EligibilityRuleResult> */
    private function udTwoRules(ParticipantProfile $profile, ?string $educationCode, ?string $paperTitle, CarbonImmutable $asOf): array
    {
        $holdsPosition = $profile->menduduki_jabatan;
        $echelon = $profile->echelonReference?->kode;
        $correctEchelon = $holdsPosition && is_string($echelon) && preg_match('/^(III|IV)\./', $echelon) === 1;
        $correctRank = $profile->rankGrade?->golongan === 'III/d';
        $enoughTenure = $profile->tmt_pangkat !== null
            && CarbonImmutable::instance($profile->tmt_pangkat)->addYears(4)->startOfDay()->lte($asOf->startOfDay());
        $educationEligible = (self::EDUCATION_ORDER[$educationCode] ?? PHP_INT_MAX) < self::EDUCATION_ORDER['s-2'];
        $hasPaperTitle = filled($paperTitle);

        return [
            new EligibilityRuleResult('structural_position', $holdsPosition, $holdsPosition ? 'Status jabatan struktural sesuai.' : 'UD II hanya untuk peserta yang menduduki jabatan struktural.'),
            new EligibilityRuleResult('eselon', $correctEchelon, $correctEchelon ? 'Eselon III/IV sesuai.' : 'UD II mensyaratkan jabatan struktural Eselon III atau IV.'),
            new EligibilityRuleResult('rank_exact', $correctRank, $correctRank ? 'Pangkat III/d sesuai.' : 'UD II mensyaratkan pangkat Penata Tingkat I (III/d).'),
            new EligibilityRuleResult('rank_tenure', $enoughTenure, $enoughTenure ? 'Masa pangkat telah mencapai 4 tahun.' : 'TMT pangkat III/d harus telah mencapai minimal 4 tahun.'),
            new EligibilityRuleResult('education_exemption', $educationEligible, $educationEligible ? 'Pendidikan memenuhi ketentuan UD II.' : 'Peserta dengan pendidikan S-2 atau S-3 dibebaskan dari UD II.'),
            new EligibilityRuleResult('paper_title', $hasPaperTitle, $hasPaperTitle ? 'Judul makalah telah diisi.' : 'Judul makalah wajib diisi untuk UD II.'),
        ];
    }

    /** @return list<EligibilityRuleResult> */
    private function upkpRules(ParticipantProfile $profile, ?string $educationCode, ?string $paperTitle, ?bool $degreeMatchesPosition): array
    {
        $mapping = $educationCode ? (self::UPKP_BY_EDUCATION[$educationCode] ?? null) : null;
        $targetLevel = $mapping['level'] ?? null;
        $currentRankOrder = $profile->rankGrade?->urutan;
        $maximumRankOrder = $mapping ? RankGrade::query()->where('golongan', $mapping['max_grade'])->value('urutan') : null;
        $rankEligible = is_numeric($currentRankOrder) && is_numeric($maximumRankOrder) && (int) $currentRankOrder <= (int) $maximumRankOrder;
        $needsPositionDeclaration = in_array($targetLevel, ['d-iv', 's-1'], true) && $profile->menduduki_jabatan;
        $positionEligible = ! $needsPositionDeclaration || $degreeMatchesPosition === true;
        $requiresPaper = in_array($targetLevel, ['s-1', 's-2', 's-3'], true);
        $paperEligible = ! $requiresPaper || filled($paperTitle);

        return [
            new EligibilityRuleResult('education_mapping', $mapping !== null, $mapping ? 'Jenjang UPKP tujuan ditentukan satu tingkat di atas pendidikan terakhir.' : 'Tidak ada jenjang UPKP lanjutan untuk pendidikan terakhir ini.'),
            new EligibilityRuleResult('rank_ceiling', $rankEligible, $rankEligible ? 'Pangkat saat ini masih berada dalam batas jenjang UPKP tujuan.' : 'Pangkat saat ini melebihi batas jenjang UPKP tujuan.'),
            new EligibilityRuleResult('position_relevance', $positionEligible, $positionEligible ? 'Kesesuaian ijazah dan jabatan terpenuhi.' : 'Ijazah D-IV/S-1 harus sesuai dengan jabatan yang diduduki.'),
            new EligibilityRuleResult('paper_title', $paperEligible, $paperEligible ? ($requiresPaper ? 'Judul makalah telah diisi.' : 'Makalah tidak diwajibkan untuk jenjang ini.') : 'Judul makalah wajib diisi untuk jenjang UPKP ini.'),
        ];
    }
}
