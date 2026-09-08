<?php

namespace App\Domain\References\Services;

use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\RankGrade;
use App\Models\RegistrationPeriod;
use App\Models\UpkpLevel;
use App\Models\WorkUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

final class ReferenceUsageCounter
{
    /** @var array<string, bool> */
    private array $availableColumns = [];

    /**
     * Count current dependent rows without requiring migrations from later tasks.
     */
    public function count(Model $reference): int
    {
        $dependencies = $this->dependenciesFor($reference);

        return array_sum(array_map(
            fn (array $dependency): int => $this->countRows($dependency[0], $dependency[1], $reference->getKey()),
            $dependencies,
        ));
    }

    /**
     * Attach usage_count to a homogeneous model collection with one grouped query
     * per available dependency instead of one query per reference row.
     *
     * @param  Collection<int, Model>  $references
     */
    public function attachCounts(Collection $references): void
    {
        if ($references->isEmpty()) {
            return;
        }

        $first = $references->first();
        $dependencies = $this->dependenciesFor($first);
        $ids = $references->modelKeys();
        $counts = array_fill_keys($ids, 0);

        foreach ($dependencies as [$table, $column]) {
            if (! $this->columnIsAvailable($table, $column)) {
                continue;
            }

            DB::table($table)
                ->select($column)
                ->selectRaw('COUNT(*) AS aggregate')
                ->whereIn($column, $ids)
                ->groupBy($column)
                ->get()
                ->each(function (object $row) use (&$counts, $column): void {
                    $counts[$row->{$column}] += (int) $row->aggregate;
                });
        }

        $references->each(
            fn (Model $reference) => $reference->setAttribute('usage_count', $counts[$reference->getKey()] ?? 0),
        );
    }

    /** @return array<int, array{0: string, 1: string}> */
    private function dependenciesFor(Model $reference): array
    {
        return match (true) {
            $reference instanceof RegistrationPeriod => [
                ['registrations', 'period_id'],
                ['period_requirements', 'period_id'],
            ],
            $reference instanceof ExamCategory => [
                ['registrations', 'category_id'],
                ['period_requirements', 'category_id'],
            ],
            $reference instanceof UpkpLevel => [
                ['registrations', 'upkp_level_id'],
                ['period_requirements', 'upkp_level_id'],
            ],
            $reference instanceof Institution => [
                ['work_units', 'institution_id'],
                ['participant_profiles', 'institution_id'],
            ],
            $reference instanceof WorkUnit => [
                ['participant_profiles', 'work_unit_id'],
            ],
            $reference instanceof RankGrade => [
                ['participant_profiles', 'rank_grade_id'],
            ],
            $reference instanceof Echelon => [
                ['participant_profiles', 'echelon_id'],
            ],
            $reference instanceof EducationLevel => [
                ['participant_profiles', 'education_level_id'],
            ],
            default => throw new InvalidArgumentException('Jenis referensi tidak didukung.'),
        };
    }

    private function countRows(string $table, string $column, mixed $id): int
    {
        if (! $this->columnIsAvailable($table, $column)) {
            return 0;
        }

        return DB::table($table)->where($column, $id)->count();
    }

    private function columnIsAvailable(string $table, string $column): bool
    {
        $key = $table.'.'.$column;

        return $this->availableColumns[$key] ??= Schema::hasTable($table) && Schema::hasColumn($table, $column);
    }
}
