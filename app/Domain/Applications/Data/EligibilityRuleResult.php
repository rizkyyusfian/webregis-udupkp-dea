<?php

namespace App\Domain\Applications\Data;

final readonly class EligibilityRuleResult
{
    public function __construct(
        public string $code,
        public bool $passed,
        public string $message,
    ) {}

    /** @return array{code: string, passed: bool, message: string} */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'passed' => $this->passed,
            'message' => $this->message,
        ];
    }
}
