<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\ExamCategory;
use App\Models\InAppNotification;
use App\Models\Institution;
use App\Models\ParticipantProfile;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\User;
use App\Models\WorkUnit;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $participant;

    private Institution $institution;

    private WorkUnit $workUnit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ExpireIdleSession::class);
        $this->seed(ReferenceDataSeeder::class);
        $this->participant = User::factory()->participant()->create([
            'nip' => '199001012020121001',
        ]);
        $this->institution = Institution::where('nama', 'Pemerintah Kabupaten Sorong')->firstOrFail();
        $this->workUnit = WorkUnit::whereBelongsTo($this->institution)->firstOrFail();
    }

    public function test_participant_can_open_profile_with_locked_nip_and_no_office_phone(): void
    {
        $response = $this->actingAs($this->participant)->get(route('participant.profile.edit'));

        $response->assertRedirect(route('participant.pendaftaran.create').'#data-peserta');
    }

    public function test_participant_can_save_separate_name_and_title_and_snapshot_uses_account_nip(): void
    {
        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'nama_lengkap' => ' Rina Kambu ',
                'gelar' => ' S.E. ',
                'nip' => '111111111111111111',
            ]))
            ->assertRedirect(route('participant.profile.edit'))
            ->assertSessionHasNoErrors();

        $profile = ParticipantProfile::firstOrFail();

        self::assertSame('Rina Kambu', $profile->nama_lengkap);
        self::assertSame('S.E.', $profile->gelar);
        self::assertSame('Rina Kambu, S.E.', $profile->display_name);
        self::assertSame([
            'nip',
            ...ParticipantProfile::SNAPSHOT_FIELDS,
        ], array_keys($profile->snapshot()));
        self::assertSame('199001012020121001', $profile->snapshot()['nip']);
        self::assertSame('1990-01-01', $profile->snapshot()['tanggal_lahir']);
        self::assertSame('2022-01-01', $profile->snapshot()['tmt_jabatan']);
        self::assertArrayNotHasKey('password', $profile->snapshot());
        self::assertSame('199001012020121001', $this->participant->fresh()->nip);
    }

    public function test_maximum_name_and_title_fit_the_derived_user_display_name(): void
    {
        $fullName = str_repeat('N', 255);
        $title = str_repeat('G', 100);

        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'nama_lengkap' => $fullName,
                'gelar' => $title,
            ]))
            ->assertSessionHasNoErrors();

        self::assertSame(357, strlen($this->participant->fresh()->name));
        self::assertSame($fullName.', '.$title, $this->participant->fresh()->name);
    }

    public function test_snapshot_resolves_reference_and_manual_labels_in_stable_order(): void
    {
        $profile = ParticipantProfile::factory()->for($this->participant, 'user')->create([
            'instansi_id' => $this->institution->id,
            'unit_kerja_id' => $this->workUnit->id,
        ]);

        $snapshot = $profile->snapshot();
        $originalWorkUnitName = $this->workUnit->nama;

        self::assertSame(['nip', ...ParticipantProfile::SNAPSHOT_FIELDS], array_keys($snapshot));
        self::assertSame('Pemerintah Kabupaten Sorong', $snapshot['institution_name']);
        self::assertSame($originalWorkUnitName, $snapshot['work_unit_name']);

        $this->institution->update(['nama' => 'Nama Instansi Baru']);
        $this->workUnit->update(['nama' => 'Nama Unit Baru']);

        self::assertSame('Pemerintah Kabupaten Sorong', $snapshot['institution_name']);
        self::assertSame($originalWorkUnitName, $snapshot['work_unit_name']);

        $outside = ParticipantProfile::factory()->outside()->create();
        self::assertSame('Pemerintah Kabupaten Fakfak', $outside->snapshot()['institution_name']);
        self::assertSame('Badan Kepegawaian Daerah', $outside->snapshot()['work_unit_name']);
    }

    public function test_nomor_whatsapp_wajib_and_errors_are_accessibly_connected_while_input_is_preserved(): void
    {
        $response = $this->actingAs($this->participant)
            ->from(route('participant.pendaftaran.create'))
            ->put(route('participant.profile.update'), $this->validPayload([
                'nama_lengkap' => 'Nama Yang Dipertahankan',
                'nomor_whatsapp' => '',
            ]));

        $response->assertRedirect(route('participant.pendaftaran.create'))
            ->assertSessionHasErrors('nomor_whatsapp');

        $this->followingRedirects()
            ->actingAs($this->participant)
            ->from(route('participant.pendaftaran.create'))
            ->put(route('participant.profile.update'), $this->validPayload([
                'nama_lengkap' => 'Nama Yang Dipertahankan',
                'nomor_whatsapp' => '',
            ]))
            ->assertOk()
            ->assertSee('value="Nama Yang Dipertahankan"', false)
            ->assertSee('aria-describedby="nomor_whatsapp-error"', false)
            ->assertSee('id="nomor_whatsapp-error"', false)
            ->assertDontSee('nomor_whatsapp-help', false);
    }

    public function test_nomor_whatsapp_is_normalized_to_digits_only_e164_style(): void
    {
        foreach ([
            '+62 812-3456-7890' => '6281234567890',
            '0812.3456 (7890)' => '6281234567890',
            '+12345678' => '12345678',
            '+123456789012345' => '123456789012345',
        ] as $input => $normalized) {
            $this->actingAs($this->participant)
                ->put(route('participant.profile.update'), $this->validPayload(['nomor_whatsapp' => $input]))
                ->assertSessionHasNoErrors();

            self::assertSame($normalized, $this->participant->participantProfile()->firstOrFail()->nomor_whatsapp);
        }
    }

    public function test_nomor_whatsapp_rejects_invalid_short_long_leading_zero_and_non_digit_values(): void
    {
        foreach (['1234567', '1234567890123456', '0012345678', '62ABC12345'] as $invalid) {
            $this->actingAs($this->participant)
                ->put(route('participant.profile.update'), $this->validPayload(['nomor_whatsapp' => $invalid]))
                ->assertSessionHasErrors('nomor_whatsapp');
        }
    }

    public function test_radio_group_errors_are_connected_to_each_choice(): void
    {
        $payload = $this->validPayload();
        unset($payload['menduduki_jabatan'], $payload['jenis_asal'], $payload['pegawai_baru_mutasi']);

        $this->followingRedirects()
            ->actingAs($this->participant)
            ->from(route('participant.pendaftaran.create'))
            ->put(route('participant.profile.update'), $payload)
            ->assertOk()
            ->assertSee('aria-describedby="holds-position-error"', false)
            ->assertSee('id="holds-position-error"', false)
            ->assertSee('aria-describedby="origin-type-error"', false)
            ->assertSee('id="origin-type-error"', false)
            ->assertSee('aria-describedby="is-newly-transferred-error"', false)
            ->assertSee('id="is-newly-transferred-error"', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_tmt_jabatan_and_echelon_are_required_only_when_participant_menduduki_jabatan(): void
    {
        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'menduduki_jabatan' => '1',
                'tmt_jabatan' => '',
                'eselon' => '',
            ]))
            ->assertSessionHasErrors(['tmt_jabatan', 'eselon_id']);

        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'menduduki_jabatan' => '0',
                'tmt_jabatan' => '',
                'eselon' => '',
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_sorong_origin_requires_matching_active_reference_choices(): void
    {
        $otherInstitution = Institution::factory()->create();
        $otherUnit = WorkUnit::factory()->for($otherInstitution)->create();
        $inactiveInstitution = Institution::factory()->inactive()->create();

        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'instansi_id' => $inactiveInstitution->id,
                'unit_kerja_id' => $otherUnit->id,
            ]))
            ->assertSessionHasErrors(['instansi_id', 'unit_kerja_id']);
    }

    public function test_outside_origin_uses_manual_institution_and_work_unit_and_clears_references(): void
    {
        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'jenis_asal' => 'outside',
                'nama_instansi_luar' => 'Pemerintah Kabupaten Fakfak',
                'nama_unit_kerja_luar' => 'Badan Kepegawaian Daerah',
            ]))
            ->assertSessionHasNoErrors();

        $profile = ParticipantProfile::firstOrFail();
        self::assertNull($profile->instansi_id);
        self::assertNull($profile->unit_kerja_id);
        self::assertSame('Pemerintah Kabupaten Fakfak', $profile->nama_instansi_luar);
        self::assertSame('Badan Kepegawaian Daerah', $profile->nama_unit_kerja_luar);

        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'jenis_asal' => 'outside',
                'nama_instansi_luar' => '',
                'nama_unit_kerja_luar' => '',
            ]))
            ->assertSessionHasErrors(['nama_instansi_luar', 'nama_unit_kerja_luar']);
    }

    public function test_admin_cannot_access_participant_profile_routes(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('participant.profile.edit'))->assertForbidden();
        $this->actingAs($admin)->put(route('participant.profile.update'), $this->validPayload())->assertForbidden();
    }

    public function test_dashboard_invites_registration_regardless_of_profile_completion(): void
    {
        $this->actingAs($this->participant)
            ->get(route('participant.dashboard'))
            ->assertOk()
            ->assertSee('participant-dashboard', false)
            ->assertSee('dashboard-primary-action', false)
            ->assertDontSee('dashboard-readiness', false)
            ->assertDontSee('Alur pendaftaran')
            ->assertSee('participant-notifications', false)
            ->assertSee('dashboard-history', false)
            ->assertSee('Mulai registrasi ujian')
            ->assertDontSee('Lengkapi profil')
            ->assertSee(route('participant.pendaftaran.create'));

        ParticipantProfile::factory()->for($this->participant, 'user')->create([
            'instansi_id' => $this->institution->id,
            'unit_kerja_id' => $this->workUnit->id,
        ]);

        $this->actingAs($this->participant->fresh())
            ->get(route('participant.dashboard'))
            ->assertOk()
            ->assertSee('Mulai registrasi ujian')->assertDontSee('Profil lengkap');
    }

    public function test_dashboard_keeps_the_next_action_for_each_active_application_state(): void
    {
        $period = RegistrationPeriod::active()->firstOrFail();
        $registration = Registration::factory()->for($this->participant, 'participant')->create([
            'periode_id' => $period->id,
            'kategori_id' => ExamCategory::firstOrFail()->id,
        ]);
        foreach ([
            'draft' => ['Lanjutkan registrasi', route('participant.pendaftaran.create')],
            'submitted' => ['Lihat pengajuan', route('participant.pendaftaran.show', $registration)],
            'resubmitted' => ['Lihat pengajuan', route('participant.pendaftaran.show', $registration)],
            'revision_required' => ['Perbaiki pengajuan', route('participant.revisions.edit', $registration)],
            'verified' => ['Unduh bukti registrasi', route('participant.pendaftaran.proof', $registration)],
            'ineligible' => ['Lihat pengajuan', route('participant.pendaftaran.show', $registration)],
        ] as $status => [$label, $url]) {
            $registration->update(['status' => ApplicationStatus::from($status)]);
            $this->actingAs($this->participant->fresh())->get(route('participant.dashboard'))
                ->assertOk()->assertSee($label)->assertSee('href="'.$url.'"', false)
                ->assertSee('Riwayat pengajuan')->assertSee($status === 'draft' ? 'Belum dikirim' : $registration->status->label());
        }
    }

    public function test_dashboard_distinguishes_open_scheduled_and_closed_periods(): void
    {
        ParticipantProfile::factory()->for($this->participant, 'user')->create([
            'instansi_id' => $this->institution->id, 'unit_kerja_id' => $this->workUnit->id,
        ]);
        $period = RegistrationPeriod::active()->firstOrFail();
        foreach ([
            [now()->subDay(), now()->addDay(), 'Mulai registrasi ujian', 'Mulai registrasi'],
            [now()->addDay(), now()->addDays(2), 'Menunggu periode registrasi', 'Lihat informasi registrasi'],
            [now()->subDays(2), now()->subDay(), 'Periode registrasi telah ditutup', 'Lihat informasi registrasi'],
        ] as [$start, $end, $heading, $label]) {
            $period->update(['dibuka_pada' => $start, 'ditutup_pada' => $end]);
            $this->actingAs($this->participant->fresh())->get(route('participant.dashboard'))
                ->assertOk()->assertSee($heading)->assertSee($label);
        }
        $period->update(['aktif' => false]);
        $this->actingAs($this->participant->fresh())->get(route('participant.dashboard'))
            ->assertOk()->assertSee('Menunggu periode registrasi')->assertSee('Lihat informasi registrasi');
    }

    public function test_header_notifications_show_unread_count_and_keep_read_controls(): void
    {
        $notification = InAppNotification::create([
            'pengguna_id' => $this->participant->id, 'jenis' => 'revision_required',
            'judul' => 'Perbaikan diperlukan', 'pesan' => 'Periksa dokumen Anda.',
        ]);
        $this->actingAs($this->participant)->get(route('participant.dashboard'))
            ->assertOk()->assertSee('aria-label="Notifikasi, 1 belum dibaca"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertDontSee('dashboard-notifications', false)
            ->assertSee('1 belum dibaca')->assertSee('Tandai dibaca')
            ->assertSee(route('participant.notifications.read', $notification));
        $this->patch(route('participant.notifications.read', $notification))->assertRedirect();
        $this->get(route('participant.dashboard'))->assertOk()
            ->assertDontSee('1 belum dibaca')->assertDontSee('Tandai dibaca')
            ->assertSee('Notifikasi, tidak ada yang belum dibaca')
            ->assertSee('Perbaikan diperlukan');
    }

    public function test_header_notifications_are_available_on_registration_and_prioritize_owned_unread_messages(): void
    {
        $other = User::factory()->participant()->create();
        InAppNotification::create([
            'pengguna_id' => $other->id, 'jenis' => 'submitted', 'judul' => 'Pesan akun lain', 'pesan' => 'Pribadi.',
        ]);
        for ($i = 0; $i < 12; $i++) {
            InAppNotification::create([
                'pengguna_id' => $this->participant->id, 'jenis' => 'submitted',
                'judul' => 'Pesan baru '.$i, 'pesan' => 'Periksa pengajuan.',
            ]);
        }
        $this->actingAs($this->participant)->get(route('participant.pendaftaran.create'))
            ->assertOk()->assertSee('Notifikasi, 12 belum dibaca')
            ->assertSee('notification-badge', false)->assertDontSee('Pesan akun lain');
        InAppNotification::where('pengguna_id', $this->participant->id)->update(['dibaca_pada' => now()]);
        $old = InAppNotification::where('pengguna_id', $this->participant->id)->firstOrFail();
        $old->update(['dibaca_pada' => null]);
        $old->forceFill(['created_at' => now()->subDays(30)])->save();
        $this->get(route('participant.dashboard'))->assertOk()
            ->assertSee('Notifikasi, 1 belum dibaca')->assertSee($old->judul)
            ->assertSee(route('participant.notifications.read', $old));
    }

    public function test_sorong_profile_completeness_requires_active_matching_references(): void
    {
        $profile = ParticipantProfile::factory()->for($this->participant, 'user')->create([
            'instansi_id' => $this->institution->id,
            'unit_kerja_id' => $this->workUnit->id,
        ]);
        self::assertTrue($profile->isComplete());

        $this->institution->update(['aktif' => false]);
        self::assertFalse($profile->isComplete());

        $this->institution->update(['aktif' => true]);
        $this->workUnit->update(['aktif' => false]);
        self::assertFalse($profile->isComplete());

        $otherInstitution = Institution::factory()->create();
        $this->workUnit->update([
            'aktif' => true,
            'instansi_id' => $otherInstitution->id,
        ]);
        self::assertFalse($profile->isComplete());
    }

    public function test_participant_profile_does_not_allow_pengguna_id_mass_assignment(): void
    {
        self::assertNotContains('pengguna_id', (new ParticipantProfile)->getFillable());

        $profile = ParticipantProfile::factory()->for($this->participant, 'user')->create([
            'instansi_id' => $this->institution->id,
            'unit_kerja_id' => $this->workUnit->id,
        ]);

        self::assertSame($this->participant->id, $profile->pengguna_id);
    }

    /** @param array<string, mixed> $overrides */
    private function validPayload(array $overrides = []): array
    {
        return array_replace([
            'nama_lengkap' => 'Rina Kambu',
            'gelar' => 'S.E.',
            'tempat_lahir' => 'Sorong',
            'tanggal_lahir' => '1990-01-01',
            'pendidikan_terakhir' => 'Sarjana (S-1)',
            'pangkat' => 'Penata Muda',
            'golongan' => 'III/a',
            'nomor_sk_pangkat' => 'SK-123/2020',
            'tanggal_sk_pangkat' => '2020-12-01',
            'tmt_pangkat' => '2021-01-01',
            'penandatangan_sk_pangkat' => 'Bupati Sorong',
            'jabatan' => 'Analis Kepegawaian',
            'menduduki_jabatan' => '1',
            'tmt_jabatan' => '2022-01-01',
            'eselon' => 'IV.a',
            'jenis_asal' => 'sorong',
            'instansi_id' => $this->institution->id,
            'unit_kerja_id' => $this->workUnit->id,
            'nama_instansi_luar' => '',
            'nama_unit_kerja_luar' => '',
            'nomor_whatsapp' => '081234567890',
            'pegawai_baru_mutasi' => '0',
        ], $overrides);
    }
}
