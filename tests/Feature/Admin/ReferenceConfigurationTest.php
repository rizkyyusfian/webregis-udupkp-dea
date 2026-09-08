<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\ExpireIdleSession;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\RankGrade;
use App\Models\RegistrationPeriod;
use App\Models\User;
use App\Models\WorkUnit;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReferenceConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
        $this->seed(ReferenceDataSeeder::class);
        $this->admin = User::factory()->admin()->create(['must_change_password' => false]);
    }

    public function test_periods_use_full_wit_calendar_days(): void
    {
        RegistrationPeriod::all()->each->update(['is_active' => false]);

        $this->actingAs($this->admin)->post(route('admin.periods.store'), [
            'name' => 'Periode Oktober',
            'opens_at' => '2026-10-01',
            'closes_at' => '2026-10-31',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $period = RegistrationPeriod::where('name', 'Periode Oktober')->firstOrFail();
        self::assertSame('2026-10-01 00:00:00', $period->opens_at->timezone('Asia/Jayapura')->format('Y-m-d H:i:s'));
        self::assertSame('2026-10-31 23:59:59', $period->closes_at->timezone('Asia/Jayapura')->format('Y-m-d H:i:s'));
    }

    public function test_only_one_period_can_be_active_and_invalid_range_is_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.periods.store'), [
            'name' => 'Periode Kedua', 'opens_at' => '2026-10-01', 'closes_at' => '2026-10-31', 'is_active' => '1',
        ])->assertSessionHasErrors('is_active', null, 'period-create');

        RegistrationPeriod::all()->each->update(['is_active' => false]);
        $this->actingAs($this->admin)->post(route('admin.periods.store'), [
            'name' => 'Periode Salah', 'opens_at' => '2026-10-31', 'closes_at' => '2026-10-01', 'is_active' => '0',
        ])->assertSessionHasErrors('closes_at', null, 'period-create');
    }

    public function test_official_reference_page_contains_only_four_editable_master_types(): void
    {
        $this->actingAs($this->admin)->get(route('admin.references.index'))
            ->assertOk()
            ->assertSee('OPD Kabupaten Sorong')
            ->assertSee('Pangkat dan golongan')
            ->assertSee('Eselon')
            ->assertSee('Pendidikan')
            ->assertDontSee('Kategori ujian')
            ->assertDontSee('Jenjang UPKP');
    }

    public function test_admin_can_create_and_deactivate_each_editable_reference_type(): void
    {
        $institution = Institution::where('name', 'Pemerintah Kabupaten Sorong')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.references.opds.store'), ['name' => 'UNIT PELAKSANA BARU'])->assertSessionHasNoErrors();
        $this->post(route('admin.references.rank-grades.store'), ['code' => 'x-a', 'name' => 'Pangkat Uji', 'grade' => 'X/a'])->assertSessionHasNoErrors();
        $this->post(route('admin.references.echelons.store'), ['code' => 'VI.a', 'minimum_grade' => 'I/a', 'maximum_grade' => 'I/b'])->assertSessionHasNoErrors();
        $this->post(route('admin.references.education.store'), ['code' => 'd-v', 'name' => 'Diploma V (D-V)'])->assertSessionHasNoErrors();

        $opd = WorkUnit::whereBelongsTo($institution)->where('name', 'UNIT PELAKSANA BARU')->firstOrFail();
        $rank = RankGrade::where('code', 'x-a')->firstOrFail();
        $echelon = Echelon::where('code', 'VI.a')->firstOrFail();
        $education = EducationLevel::where('code', 'd-v')->firstOrFail();
        $this->patch(route('admin.references.opds.deactivate', $opd))->assertRedirect();
        $this->patch(route('admin.references.rank-grades.deactivate', $rank))->assertRedirect();
        $this->patch(route('admin.references.echelons.deactivate', $echelon))->assertRedirect();
        $this->patch(route('admin.references.education.deactivate', $education))->assertRedirect();

        foreach ([$opd, $rank, $echelon, $education] as $item) {
            self::assertFalse($item->fresh()->is_active);
            self::assertSame($this->admin->id, $item->fresh()->deactivated_by);
        }
    }

    public function test_participant_cannot_access_or_write_reference_configuration(): void
    {
        $participant = User::factory()->participant()->create();
        $this->actingAs($participant)->get(route('admin.references.index'))->assertForbidden();
        $this->post(route('admin.references.opds.store'), ['name' => 'Tidak boleh dibuat'])->assertForbidden();
        $this->assertDatabaseMissing('work_units', ['name' => 'Tidak boleh dibuat']);
    }
}
