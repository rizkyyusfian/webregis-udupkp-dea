<?php

namespace App\Domain\Applications\Data;

use Carbon\CarbonImmutable;

final readonly class EligibilityResult
{
    /** @param list<EligibilityRuleResult> $rules */
    public function __construct(
        public bool $eligible,
        public string $categoryCode,
        public ?string $upkpLevelCode,
        public bool $requiresPaper,
        public array $rules,
        public CarbonImmutable $evaluatedAt,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'eligible' => $this->eligible,
            'category_code' => $this->categoryCode,
            'upkp_level_code' => $this->upkpLevelCode,
            'requires_paper' => $this->requiresPaper,
            'rules' => array_map(fn (EligibilityRuleResult $rule): array => $rule->toArray(), $this->rules),
            'evaluated_at' => $this->evaluatedAt->toIso8601String(),
        ];
    }
}
