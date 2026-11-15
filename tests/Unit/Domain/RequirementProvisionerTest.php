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

        $photo = Requirement::where('kode', 'pas-foto')->firstOrFail();
        self::assertSame(['jpg', 'jpeg', 'png'], $photo->ekstensi_diizinkan);
        self::assertSame(2048, $photo->ukuran_maksimal_kb);

        $pddikti = Requirement::where('kode', 'pddikti')->firstOrFail();
        self::assertSame(['jpg', 'jpeg', 'png', 'pdf'], $pddikti->ekstensi_diizinkan);
        self::assertSame(2048, $pddikti->ukuran_maksimal_kb);
        self::assertSame([2048], Requirement::query()->pluck('ukuran_maksimal_kb')->unique()->values()->all());

        $pddiktiLevels = PeriodRequirement::query()
            ->where('persyaratan_id', $pddikti->id)
            ->with('upkpLevel')
            ->get()
            ->pluck('upkpLevel.kode')
            ->sort()
            ->values()
            ->all();
        self::assertSame(['d-iii', 'd-iv', 's-1', 's-2', 's-3'], $pddiktiLevels);

        $papers = PeriodRequirement::query()
            ->whereBelongsTo(Requirement::where('kode', 'makalah')->firstOrFail())
            ->with(['category', 'upkpLevel'])
            ->get();
        self::assertTrue($papers->contains(fn (PeriodRequirement $row): bool => $row->category?->kode === 'ud-ii' && $row->jenjang_upkp_id === null));
        self::assertSame(
            ['s-1', 's-2', 's-3'],
            $papers->where('category.kode', 'upkp')->pluck('upkpLevel.kode')->sort()->values()->all(),
        );

        self::assertFalse(Requirement::query()->whereIn('kode', ['pembayaran', 'uraian-tugas'])->exists());
    }
}
