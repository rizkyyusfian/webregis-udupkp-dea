<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\ExpireIdleSession;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\RegistrationPeriod;
use App\Models\UpkpLevel;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReferenceConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_only_one_registration_period_can_be_active(): void
    {
        RegistrationPeriod::factory()->create(['is_active' => true]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.periods.store'), [
                'name' => 'Periode Kedua',
                'opens_at' => '2026-10-01 08:00',
                'closes_at' => '2026-10-31 23:59',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('is_active', null, 'period-create');
    }

    public function test_close_time_must_follow_open_time(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.periods.store'), [
                'name' => 'Periode Salah',
                'opens_at' => '2026-10-31 23:59',
                'closes_at' => '2026-10-01 08:00',
                'is_active' => false,
            ])
            ->assertSessionHasErrors('closes_at', null, 'period-create');

        $this->actingAs($admin)
            ->get(route('admin.periods.index'))
            ->assertOk()
            ->assertSee('id="period-error-summary"', false)
            ->assertSee('role="alert"', false)
            ->assertSee('aria-describedby="period-create-closes-at-error"', false);
    }

    public function test_participant_cannot_access_configuration(): void
    {
        $participant = User::factory()->participant()->create();

        $this->actingAs($participant)->get(route('admin.periods.index'))->assertForbidden();
        $this->actingAs($participant)->get(route('admin.references.index'))->assertForbidden();
    }

    public function test_participant_cannot_use_configuration_write_routes(): void
    {
        $participant = User::factory()->participant()->create();
        $institution = Institution::factory()->create();

        $this->actingAs($participant)
            ->post(route('admin.references.institutions.store'), ['name' => 'Tidak boleh dibuat'])
            ->assertForbidden();
        $this->actingAs($participant)
            ->patch(route('admin.references.institutions.deactivate', $institution))
            ->assertForbidden();

        $this->assertDatabaseMissing('institutions', ['name' => 'Tidak boleh dibuat']);
        self::assertTrue($institution->fresh()->is_active);
    }

    public function test_admin_can_open_period_configuration_page(): void
    {
        $period = RegistrationPeriod::factory()->create(['name' => 'Periode 2026']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.periods.index'))
            ->assertOk()
            ->assertSee($period->name)
            ->assertSee('Tambah periode');
    }

    public function test_admin_can_create_exact_exam_categories_and_upkp_levels(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([
            'ud-i' => 'Ujian Dinas Tingkat I',
            'ud-ii' => 'Ujian Dinas Tingkat II',
            'upkp' => 'Ujian Penyesuaian Kenaikan Pangkat',
        ] as $code => $name) {
            $this->actingAs($admin)->post(route('admin.references.categories.store'), compact('code', 'name'))
                ->assertRedirect(route('admin.references.index'));
        }

        foreach (['SMP', 'SMA', 'S-1', 'S-2', 'S-3'] as $level) {
            $this->actingAs($admin)->post(route('admin.references.levels.store'), [
                'code' => strtolower(str_replace('-', '', $level)),
                'name' => $level,
            ])->assertRedirect(route('admin.references.index'));
        }

        self::assertSame(3, ExamCategory::count());
        self::assertSame(['SMP', 'SMA', 'S-1', 'S-2', 'S-3'], UpkpLevel::query()->orderBy('sort_order')->pluck('name')->all());
    }

    public function test_references_are_deactivated_and_never_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $institution = Institution::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.references.institutions.deactivate', $institution))
            ->assertRedirect(route('admin.references.index'));

        $institution->refresh();
        self::assertFalse($institution->is_active);
        self::assertNotNull($institution->deactivated_at);
        self::assertSame($admin->id, $institution->deactivated_by);
        $this->assertDatabaseHas('institutions', ['id' => $institution->id]);
    }

    public function test_inactive_institutions_do_not_appear_as_options_for_new_work_units(): void
    {
        $admin = User::factory()->admin()->create();
        $active = Institution::factory()->create(['name' => 'Instansi Aktif']);
        $inactive = Institution::factory()->inactive()->create(['name' => 'Instansi Nonaktif']);

        $response = $this->actingAs($admin)->get(route('admin.references.index'));

        $response->assertOk()
            ->assertSee('value="'.$active->id.'"', false)
            ->assertDontSee('value="'.$inactive->id.'"', false);
        self::assertSame([$active->id], Institution::active()->pluck('id')->all());
    }

    public function test_admin_can_create_institutions_and_work_units(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.references.institutions.store'), [
            'name' => 'Pemerintah Kabupaten Sorong',
        ])->assertSessionHasNoErrors();

        $institution = Institution::firstOrFail();

        $this->actingAs($admin)->post(route('admin.references.work-units.store'), [
            'institution_id' => $institution->id,
            'name' => 'Badan Kepegawaian dan Pengembangan SDM',
        ])->assertSessionHasNoErrors();

        self::assertSame(1, WorkUnit::active()->count());
    }

    public function test_active_work_unit_cannot_be_created_or_moved_to_an_inactive_institution(): void
    {
        $admin = User::factory()->admin()->create();
        $activeInstitution = Institution::factory()->create();
        $inactiveInstitution = Institution::factory()->inactive()->create();
        $workUnit = WorkUnit::factory()->for($activeInstitution)->create();

        $this->actingAs($admin)
            ->post(route('admin.references.work-units.store'), [
                'institution_id' => $inactiveInstitution->id,
                'name' => 'Unit Tidak Sah',
            ])
            ->assertSessionHasErrors('institution_id', null, 'work-unit-create');

        $this->actingAs($admin)
            ->put(route('admin.references.work-units.update', $workUnit), [
                'institution_id' => $inactiveInstitution->id,
                'name' => $workUnit->name,
            ])
            ->assertSessionHasErrors('institution_id', null, 'work-unit-'.$workUnit->id);

        $this->assertDatabaseMissing('work_units', ['name' => 'Unit Tidak Sah']);
        self::assertSame($activeInstitution->id, $workUnit->fresh()->institution_id);
        self::assertTrue($workUnit->fresh()->is_active);
    }

    public function test_active_scopes_hide_inactive_categories_levels_and_work_units(): void
    {
        ExamCategory::factory()->create(['code' => 'ud-i']);
        ExamCategory::factory()->inactive()->create(['code' => 'ud-ii']);
        UpkpLevel::factory()->create(['code' => 'smp']);
        UpkpLevel::factory()->inactive()->create(['code' => 'sma']);
        WorkUnit::factory()->create();
        WorkUnit::factory()->inactive()->create();

        self::assertSame(1, ExamCategory::active()->count());
        self::assertSame(1, UpkpLevel::active()->count());
        self::assertSame(1, WorkUnit::active()->count());
    }

    public function test_deactivating_institution_deactivates_children_and_effective_scope_hides_them(): void
    {
        $admin = User::factory()->admin()->create();
        $institution = Institution::factory()->create();
        $workUnit = WorkUnit::factory()->for($institution)->create();

        $this->actingAs($admin)
            ->patch(route('admin.references.institutions.deactivate', $institution))
            ->assertRedirect(route('admin.references.index'));

        self::assertFalse($institution->fresh()->is_active);
        self::assertFalse($workUnit->fresh()->is_active);
        self::assertSame($admin->id, $workUnit->fresh()->deactivated_by);
        self::assertNotNull($workUnit->fresh()->deactivated_at);
        self::assertFalse(WorkUnit::active()->whereKey($workUnit)->exists());
    }

    public function test_work_unit_may_keep_its_inactive_parent_but_cannot_activate_until_parent_is_active(): void
    {
        $admin = User::factory()->admin()->create();
        $institution = Institution::factory()->inactive()->create();
        $workUnit = WorkUnit::factory()->for($institution)->inactive()->create(['name' => 'Unit Lama']);

        $this->actingAs($admin)
            ->get(route('admin.references.index'))
            ->assertOk()
            ->assertSee($institution->name.' (nonaktif; dipertahankan)');

        $this->actingAs($admin)
            ->put(route('admin.references.work-units.update', $workUnit), [
                'institution_id' => $institution->id,
                'name' => 'Unit Lama Diperbarui',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->patch(route('admin.references.work-units.activate', $workUnit))
            ->assertSessionHasErrors('work_unit', null, 'work-unit-'.$workUnit->id);

        self::assertSame($institution->id, $workUnit->fresh()->institution_id);
        self::assertSame('Unit Lama Diperbarui', $workUnit->fresh()->name);
        self::assertFalse($workUnit->fresh()->is_active);
    }

    public function test_work_unit_activation_clears_deactivation_metadata_when_parent_is_active(): void
    {
        $admin = User::factory()->admin()->create();
        $institution = Institution::factory()->create();
        $workUnit = WorkUnit::factory()->for($institution)->inactive()->create();

        $this->actingAs($admin)
            ->patch(route('admin.references.work-units.activate', $workUnit))
            ->assertRedirect(route('admin.references.index'));

        $workUnit->refresh();
        self::assertTrue($workUnit->is_active);
        self::assertNull($workUnit->deactivated_at);
        self::assertNull($workUnit->deactivated_by);
    }

    public function test_reference_deactivation_metadata_is_recorded_for_each_reference_type(): void
    {
        $admin = User::factory()->admin()->create();
        $category = ExamCategory::factory()->create(['code' => 'ud-i']);
        $level = UpkpLevel::factory()->create(['code' => 's1']);
        $workUnit = WorkUnit::factory()->create();

        foreach ([
            [route('admin.references.categories.deactivate', $category), $category],
            [route('admin.references.levels.deactivate', $level), $level],
            [route('admin.references.work-units.deactivate', $workUnit), $workUnit],
        ] as [$route, $reference]) {
            $this->actingAs($admin)->patch($route)->assertRedirect(route('admin.references.index'));
            $reference->refresh();
            self::assertFalse($reference->is_active);
            self::assertNotNull($reference->deactivated_at);
            self::assertSame($admin->id, $reference->deactivated_by);
        }
    }

    public function test_usage_counts_are_computed_from_existing_dependencies(): void
    {
        $admin = User::factory()->admin()->create();
        $institution = Institution::factory()->create(['name' => 'Instansi Dengan Unit']);
        WorkUnit::factory()->count(2)->for($institution)->create();

        $this->actingAs($admin)
            ->get(route('admin.references.index'))
            ->assertOk()
            ->assertSee('2 penggunaan terkait');
    }

    public function test_reference_validation_errors_are_scoped_and_connected_to_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->from(route('admin.references.index'))
            ->post(route('admin.references.work-units.store'), [
                'institution_id' => '',
                'name' => '',
            ]);

        $response->assertSessionHasErrors(['institution_id', 'name'], null, 'work-unit-create');

        $this->actingAs($admin)
            ->get(route('admin.references.index'))
            ->assertOk()
            ->assertSee('id="reference-error-summary"', false)
            ->assertSee('aria-describedby="work-unit-create-institution-error"', false)
            ->assertSee('aria-describedby="work-unit-create-name-error"', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_usage_counts_are_batched_instead_of_queried_per_reference_row(): void
    {
        $admin = User::factory()->admin()->create();
        Institution::factory()->count(12)->has(WorkUnit::factory()->count(2))->create();

        \DB::flushQueryLog();
        \DB::enableQueryLog();

        $this->actingAs($admin)->get(route('admin.references.index'))->assertOk();

        $aggregateQueries = collect(\DB::getQueryLog())
            ->pluck('query')
            ->filter(fn (string $query): bool => str_contains(strtolower($query), 'count(*) as aggregate'));

        // Work units plus the two profile foreign keys are each counted once,
        // regardless of how many reference rows are rendered.
        self::assertCount(3, $aggregateQueries);
    }
}
