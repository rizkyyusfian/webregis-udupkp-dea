<?php

namespace App\Domain\Reports\Events;

final readonly class ReportExported
{
    /** @param array<string, mixed> $filters */
    public function __construct(
        public int $actorId,
        public string $format,
        public array $filters,
        public int $rowCount,
    ) {}
}
