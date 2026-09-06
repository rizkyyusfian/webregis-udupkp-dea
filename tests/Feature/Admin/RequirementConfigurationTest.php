<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\ExpireIdleSession;
use App\Models\ExamCategory;
use App\Models\PeriodRequirement;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
use App\Models\UpkpLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RequirementConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_only_admin_can_access_requirement_configuration(): void
    {
        $participant = User::factory()->participant()->create();

        $this->actingAs($participant)->get(route('admin.requirements.index'))->assertForbidden();
        $this->actingAs($participant)->post(route('admin.requirements.store'), $this->definition())->assertForbidden();
    }

    public function test_admin_creates_normalized_requirement_with_two_megabyte_limit(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.requirements.store'), $this->definition([
            'code' => 'SK Pangkat Terakhir',
            'accepted_extensions' => 'PDF, pdf',
            'accepted_mime_types' => 'application/pdf',
        ]))->assertRedirect(route('admin.requirements.index'));

        $requirement = Requirement::firstOrFail();
        self::assertSame('sk_pangkat_terakhir', $requirement->code);
        self::assertSame(['pdf'], $requirement->accepted_extensions);
        self::assertSame(2048, $requirement->max_size_kb);

        $this->actingAs($admin)->post(route('admin.requirements.store'), $this->definition([
            'code' => 'too_large',
            'max_size_kb' => 2049,
        ]))->assertSessionHasErrors('max_size_kb', null, 'requirement-create');
    }

    public function test_level_can_only_be_applied_to_upkp_category(): void
    {
        $admin = User::factory()->admin()->create();
        $period = RegistrationPeriod::factory()->create();
        $udOne = ExamCategory::factory()->create(['code' => 'ud-i']);
        $level = UpkpLevel::factory()->create(['code' => 's1']);
        $requirement = Requirement::factory()->create();

        $this->actingAs($admin)->post(route('admin.requirements.applicabilities.store'), [
            'period_id' => $period->id,
            'category_id' => $udOne->id,
            'upkp_level_id' => $level->id,
            'requirement_id' => $requirement->id,
            'condition' => 'always',
            'is_required' => '1',
            'sort_order' => 10,
        ])->assertSessionHasErrors('upkp_level_id', null, 'applicability-create');
    }

    public function test_revision_creates_new_definition_and_applicability_versions(): void
    {
        $admin = User::factory()->admin()->create();
        $old = Requirement::factory()->create(['code' => 'rank_decree', 'version' => 1, 'name' => 'SK lama']);
        $applicability = PeriodRequirement::factory()->for($old)->create();

        $this->actingAs($admin)->put(route('admin.requirements.revise', $old), $this->definition([
            'code' => 'rank_decree',
            'name' => 'SK pangkat terbaru',
        ]))->assertRedirect(route('admin.requirements.index'));

        $old->refresh();
        $new = Requirement::active()->where('code', 'rank_decree')->firstOrFail();
        self::assertFalse($old->is_active);
        self::assertSame(2, $new->version);
        self::assertSame($old->id, $new->supersedes_id);
        self::assertFalse($applicability->fresh()->is_active);
        $this->assertDatabaseHas('period_requirements', [
            'requirement_id' => $new->id,
            'period_id' => $applicability->period_id,
            'is_active' => true,
        ]);
    }

    public function test_deactivation_preserves_definition_and_application_history(): void
    {
        $admin = User::factory()->admin()->create();
        $requirement = Requirement::factory()->create();
        $applicability = PeriodRequirement::factory()->for($requirement)->create();

        $this->actingAs($admin)
            ->patch(route('admin.requirements.deactivate', $requirement))
            ->assertRedirect(route('admin.requirements.index'));

        self::assertFalse($requirement->fresh()->is_active);
        self::assertSame($admin->id, $requirement->fresh()->deactivated_by);
        self::assertFalse($applicability->fresh()->is_active);
        $this->assertDatabaseHas('requirements', ['id' => $requirement->id]);
        $this->assertDatabaseHas('period_requirements', ['id' => $applicability->id]);
    }

    public function test_an_old_version_cannot_be_activated_while_another_version_is_active(): void
    {
        $admin = User::factory()->admin()->create();
        $old = Requirement::factory()->create(['code' => 'rank_decree', 'version' => 1, 'is_active' => false]);
        Requirement::factory()->create(['code' => 'rank_decree', 'version' => 2, 'is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.requirements.activate', $old))
            ->assertSessionHasErrors('requirement', null, 'requirement-'.$old->id);

        self::assertFalse($old->fresh()->is_active);
    }

    public function test_inactive_definition_cannot_be_revised_from_a_stale_form(): void
    {
        $admin = User::factory()->admin()->create();
        $requirement = Requirement::factory()->create(['is_active' => false]);

        $this->actingAs($admin)
            ->put(route('admin.requirements.revise', $requirement), $this->definition(['code' => $requirement->code]))
            ->assertSessionHasErrors('requirement', null, 'requirement-'.$requirement->id);

        self::assertSame(1, Requirement::where('code', $requirement->code)->count());
    }

    public function test_duplicate_active_applicability_is_rejected_even_when_order_changes(): void
    {
        $admin = User::factory()->admin()->create();
        $applicability = PeriodRequirement::factory()->create(['sort_order' => 10]);

        $payload = [
            'period_id' => $applicability->period_id,
            'category_id' => '',
            'upkp_level_id' => '',
            'requirement_id' => $applicability->requirement_id,
            'condition' => 'always',
            'is_required' => '1',
            'sort_order' => 99,
        ];

        $this->actingAs($admin)
            ->post(route('admin.requirements.applicabilities.store'), $payload)
            ->assertSessionHasErrors('requirement_id', null, 'applicability-create');
    }

    public function test_page_has_accessible_named_errors_and_no_delete_routes(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.requirements.store'), $this->definition([
            'name' => '',
            'max_size_kb' => 3000,
        ]))->assertSessionHasErrors(['name', 'max_size_kb'], null, 'requirement-create');

        $this->actingAs($admin)->get(route('admin.requirements.index'))
            ->assertOk()
            ->assertSee('id="requirements-error-summary"', false)
            ->assertSee('aria-describedby="requirement-create-name-error"', false)
            ->assertSee('aria-invalid="true"', false);

        self::assertFalse(collect(app('router')->getRoutes())->contains(
            fn ($route): bool => str_contains((string) $route->getName(), 'requirements') && in_array('DELETE', $route->methods(), true),
        ));
    }

    public function test_applicability_validation_errors_are_connected_to_their_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.requirements.applicabilities.store'), [
            'condition' => 'unknown',
            'sort_order' => 1001,
        ])->assertSessionHasErrors(['period_id', 'requirement_id', 'condition', 'sort_order'], null, 'applicability-create');

        $this->actingAs($admin)->get(route('admin.requirements.index'))
            ->assertOk()
            ->assertSee('aria-describedby="applicability-condition-error"', false)
            ->assertSee('aria-describedby="applicability-order-error"', false);
    }

    /** @param array<string, mixed> $overrides */
    private function definition(array $overrides = []): array
    {
        return array_replace([
            'code' => 'rank_decree',
            'name' => 'SK pangkat terakhir',
            'instructions' => 'Unggah dokumen yang masih berlaku.',
            'accepted_extensions' => 'pdf',
            'accepted_mime_types' => 'application/pdf',
            'max_size_kb' => 2048,
        ], $overrides);
    }
}
