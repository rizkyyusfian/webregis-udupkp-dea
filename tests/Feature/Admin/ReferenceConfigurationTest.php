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
        $this->admin = User::factory()->admin()->create(['wajib_ganti_password' => false]);
    }

    public function test_periods_use_full_wit_calendar_days(): void
    {
        RegistrationPeriod::all()->each->update(['aktif' => false]);

        $this->actingAs($this->admin)->post(route('admin.periods.store'), [
            'nama' => 'Periode Oktober',
            'dibuka_pada' => '2026-10-01',
            'ditutup_pada' => '2026-10-31',
            'aktif' => '1',
        ])->assertSessionHasNoErrors();

        $period = RegistrationPeriod::where('nama', 'Periode Oktober')->firstOrFail();
        self::assertSame('2026-10-01 00:00:00', $period->dibuka_pada->timezone('Asia/Jayapura')->format('Y-m-d H:i:s'));
        self::assertSame('2026-10-31 23:59:59', $period->ditutup_pada->timezone('Asia/Jayapura')->format('Y-m-d H:i:s'));
    }

    public function test_period_list_uses_a_table_and_edit_dialogs(): void
    {
        $this->actingAs($this->admin)->get(route('admin.periods.index'))
            ->assertOk()
            ->assertSee('<table', false)
            ->assertSee('Daftar periode')
            ->assertSee('Penggunaan')
            ->assertSee('Edit periode')
            ->assertDontSee('type="datetime-local"', false);
    }

    public function test_only_one_period_can_be_active_and_invalid_range_is_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.periods.store'), [
            'nama' => 'Periode Kedua', 'dibuka_pada' => '2026-10-01', 'ditutup_pada' => '2026-10-31', 'aktif' => '1',
        ])->assertSessionHasErrors('aktif', null, 'period-create');

        RegistrationPeriod::all()->each->update(['aktif' => false]);
        $this->actingAs($this->admin)->post(route('admin.periods.store'), [
            'nama' => 'Periode Salah', 'dibuka_pada' => '2026-10-31', 'ditutup_pada' => '2026-10-01', 'aktif' => '0',
        ])->assertSessionHasErrors('ditutup_pada', null, 'period-create');
    }

    public function test_create_period_modal_reopens_with_retained_input_and_scoped_errors(): void
    {
        $url = route('admin.periods.index');
        $this->actingAs($this->admin)->from($url)->post(route('admin.periods.store'), [
            'nama' => 'Periode belum valid', 'dibuka_pada' => '2026-10-31', 'ditutup_pada' => '2026-10-01',
        ])->assertSessionHasErrors('ditutup_pada', null, 'period-create');
        $this->get($url)->assertOk()->assertSee('id="createPeriod"', false)
            ->assertSee('data-modal-open="true"', false)->assertSee('Periode belum valid')
            ->assertSee('Tanggal penutupan harus setelah tanggal pembukaan.')
            ->assertSee('Tambah Periode')->assertDontSee('Simpan periode');
    }

    public function test_reference_edit_reopens_with_input_and_visible_validation_feedback(): void
    {
        $url = route('admin.references.index');
        $rank = RankGrade::firstOrFail();
        $this->actingAs($this->admin)->from($url)->put(route('admin.references.rank-grades.update', $rank), [
            'nama' => 'Pangkat perlu koreksi', 'kode' => $rank->kode, 'golongan' => '',
        ])->assertSessionHasErrors('golongan', null, 'rank-grade-'.$rank->id);
        $this->get($url)->assertOk()->assertSee('Perubahan referensi belum disimpan.')
            ->assertSee('Pangkat perlu koreksi')->assertSee('Golongan wajib diisi.')
            ->assertSee('aria-invalid="true"', false)->assertSee('<details  open', false);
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
        $institution = Institution::where('nama', 'Pemerintah Kabupaten Sorong')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.references.opds.store'), ['nama' => 'UNIT PELAKSANA BARU'])->assertSessionHasNoErrors();
        $this->post(route('admin.references.rank-grades.store'), ['kode' => 'x-a', 'nama' => 'Pangkat Uji', 'golongan' => 'X/a'])->assertSessionHasNoErrors();
        $this->post(route('admin.references.eselon.store'), ['kode' => 'VI.a', 'golongan_minimum' => 'I/a', 'golongan_maksimum' => 'I/b'])->assertSessionHasNoErrors();
        $this->post(route('admin.references.education.store'), ['kode' => 'd-v', 'nama' => 'Diploma V (D-V)'])->assertSessionHasNoErrors();

        $opd = WorkUnit::whereBelongsTo($institution)->where('nama', 'UNIT PELAKSANA BARU')->firstOrFail();
        $rank = RankGrade::where('kode', 'x-a')->firstOrFail();
        $echelon = Echelon::where('kode', 'VI.a')->firstOrFail();
        $education = EducationLevel::where('kode', 'd-v')->firstOrFail();
        $this->patch(route('admin.references.opds.deactivate', $opd))->assertRedirect();
        $this->patch(route('admin.references.rank-grades.deactivate', $rank))->assertRedirect();
        $this->patch(route('admin.references.eselon.deactivate', $echelon))->assertRedirect();
        $this->patch(route('admin.references.education.deactivate', $education))->assertRedirect();

        foreach ([$opd, $rank, $echelon, $education] as $item) {
            self::assertFalse($item->fresh()->aktif);
            self::assertSame($this->admin->id, $item->fresh()->dinonaktifkan_oleh);
        }
    }

    public function test_participant_cannot_access_or_write_reference_configuration(): void
    {
        $participant = User::factory()->participant()->create();
        $this->actingAs($participant)->get(route('admin.references.index'))->assertForbidden();
        $this->post(route('admin.references.opds.store'), ['nama' => 'Tidak boleh dibuat'])->assertForbidden();
        $this->assertDatabaseMissing('unit_kerja', ['nama' => 'Tidak boleh dibuat']);
    }
}
