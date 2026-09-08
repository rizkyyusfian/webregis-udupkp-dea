<?php

namespace Tests\Unit\Domain;

use App\Models\PeriodRequirement;
use App\Models\Requirement;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RequirementProvisionerTest extends TestCase
{
    use RefreshDatabase;

    public function test_online_document_matrix_matches_ud_and_upkp_rules(): void
    {
        $this->seed(ReferenceDataSeeder::class);

        $photo = Requirement::where('code', 'pas-foto')->firstOrFail();
        self::assertSame(['jpg', 'jpeg', 'png'], $photo->accepted_extensions);
        self::assertSame(2048, $photo->max_size_kb);

        $pddikti = Requirement::where('code', 'pddikti')->firstOrFail();
        self::assertSame(['jpg', 'jpeg', 'png'], $pddikti->accepted_extensions);
        self::assertSame(2048, $pddikti->max_size_kb);

        $pddiktiLevels = PeriodRequirement::query()
            ->where('requirement_id', $pddikti->id)
            ->with('upkpLevel')
            ->get()
            ->pluck('upkpLevel.code')
            ->sort()
            ->values()
            ->all();
        self::assertSame(['d-iii', 'd-iv', 's-1', 's-2', 's-3'], $pddiktiLevels);

        $papers = PeriodRequirement::query()
            ->whereBelongsTo(Requirement::where('code', 'makalah')->firstOrFail())
            ->with(['category', 'upkpLevel'])
            ->get();
        self::assertTrue($papers->contains(fn (PeriodRequirement $row): bool => $row->category?->code === 'ud-ii' && $row->upkp_level_id === null));
        self::assertSame(
            ['d-iv', 's-1', 's-2', 's-3'],
            $papers->where('category.code', 'upkp')->pluck('upkpLevel.code')->sort()->values()->all(),
        );

        self::assertFalse(Requirement::query()->whereIn('code', ['pembayaran', 'uraian-tugas'])->exists());
    }
}
