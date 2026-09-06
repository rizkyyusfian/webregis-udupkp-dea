<?php

namespace Tests\Feature\Participant;

use App\Http\Middleware\ExpireIdleSession;
use App\Models\Institution;
use App\Models\ParticipantProfile;
use App\Models\User;
use App\Models\WorkUnit;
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
        $this->participant = User::factory()->participant()->create([
            'nip' => '199001012020121001',
        ]);
        $this->institution = Institution::factory()->create([
            'name' => 'Pemerintah Kabupaten Sorong',
        ]);
        $this->workUnit = WorkUnit::factory()->for($this->institution)->create([
            'name' => 'Badan Kepegawaian dan Pengembangan SDM',
        ]);
    }

    public function test_participant_can_open_profile_with_locked_nip_and_no_office_phone(): void
    {
        $response = $this->actingAs($this->participant)->get(route('participant.profile.edit'));

        $response->assertOk()
            ->assertSee('199001012020121001')
            ->assertSee('Nama lengkap')
            ->assertSee('Gelar')
            ->assertDontSee('name="nip"', false)
            ->assertDontSee('telepon kantor', false)
            ->assertSee('value="'.$this->institution->id.'"', false)
            ->assertSee('value="'.$this->workUnit->id.'"', false);
    }

    public function test_participant_can_save_separate_name_and_title_and_snapshot_uses_account_nip(): void
    {
        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'full_name' => ' Rina Kambu ',
                'title' => ' S.E. ',
                'nip' => '111111111111111111',
            ]))
            ->assertRedirect(route('participant.profile.edit'))
            ->assertSessionHasNoErrors();

        $profile = ParticipantProfile::firstOrFail();

        self::assertSame('Rina Kambu', $profile->full_name);
        self::assertSame('S.E.', $profile->title);
        self::assertSame('Rina Kambu, S.E.', $profile->display_name);
        self::assertSame([
            'nip',
            ...ParticipantProfile::SNAPSHOT_FIELDS,
        ], array_keys($profile->snapshot()));
        self::assertSame('199001012020121001', $profile->snapshot()['nip']);
        self::assertSame('1990-01-01', $profile->snapshot()['birth_date']);
        self::assertSame('2022-01-01', $profile->snapshot()['position_tmt']);
        self::assertArrayNotHasKey('password', $profile->snapshot());
        self::assertSame('199001012020121001', $this->participant->fresh()->nip);
    }

    public function test_maximum_name_and_title_fit_the_derived_user_display_name(): void
    {
        $fullName = str_repeat('N', 255);
        $title = str_repeat('G', 100);

        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'full_name' => $fullName,
                'title' => $title,
            ]))
            ->assertSessionHasNoErrors();

        self::assertSame(357, strlen($this->participant->fresh()->name));
        self::assertSame($fullName.', '.$title, $this->participant->fresh()->name);
    }

    public function test_snapshot_resolves_reference_and_manual_labels_in_stable_order(): void
    {
        $profile = ParticipantProfile::factory()->for($this->participant, 'user')->create([
            'institution_id' => $this->institution->id,
            'work_unit_id' => $this->workUnit->id,
        ]);

        $snapshot = $profile->snapshot();

        self::assertSame(['nip', ...ParticipantProfile::SNAPSHOT_FIELDS], array_keys($snapshot));
        self::assertSame('Pemerintah Kabupaten Sorong', $snapshot['institution_name']);
        self::assertSame('Badan Kepegawaian dan Pengembangan SDM', $snapshot['work_unit_name']);

        $this->institution->update(['name' => 'Nama Instansi Baru']);
        $this->workUnit->update(['name' => 'Nama Unit Baru']);

        self::assertSame('Pemerintah Kabupaten Sorong', $snapshot['institution_name']);
        self::assertSame('Badan Kepegawaian dan Pengembangan SDM', $snapshot['work_unit_name']);

        $outside = ParticipantProfile::factory()->outside()->create();
        self::assertSame('Pemerintah Kabupaten Fakfak', $outside->snapshot()['institution_name']);
        self::assertSame('Badan Kepegawaian Daerah', $outside->snapshot()['work_unit_name']);
    }

    public function test_whatsapp_is_required_and_errors_are_accessibly_connected_while_input_is_preserved(): void
    {
        $response = $this->actingAs($this->participant)
            ->from(route('participant.profile.edit'))
            ->put(route('participant.profile.update'), $this->validPayload([
                'full_name' => 'Nama Yang Dipertahankan',
                'whatsapp' => '',
            ]));

        $response->assertRedirect(route('participant.profile.edit'))
            ->assertSessionHasErrors('whatsapp');

        $this->followingRedirects()
            ->actingAs($this->participant)
            ->from(route('participant.profile.edit'))
            ->put(route('participant.profile.update'), $this->validPayload([
                'full_name' => 'Nama Yang Dipertahankan',
                'whatsapp' => '',
            ]))
            ->assertOk()
            ->assertSee('value="Nama Yang Dipertahankan"', false)
            ->assertSee('aria-describedby="whatsapp-help whatsapp-error"', false)
            ->assertSee('id="whatsapp-error"', false);
    }

    public function test_whatsapp_is_normalized_to_digits_only_e164_style(): void
    {
        foreach ([
            '+62 812-3456-7890' => '6281234567890',
            '0812.3456 (7890)' => '6281234567890',
            '+12345678' => '12345678',
            '+123456789012345' => '123456789012345',
        ] as $input => $normalized) {
            $this->actingAs($this->participant)
                ->put(route('participant.profile.update'), $this->validPayload(['whatsapp' => $input]))
                ->assertSessionHasNoErrors();

            self::assertSame($normalized, $this->participant->participantProfile()->firstOrFail()->whatsapp);
        }
    }

    public function test_whatsapp_rejects_invalid_short_long_leading_zero_and_non_digit_values(): void
    {
        foreach (['1234567', '1234567890123456', '0012345678', '62ABC12345'] as $invalid) {
            $this->actingAs($this->participant)
                ->put(route('participant.profile.update'), $this->validPayload(['whatsapp' => $invalid]))
                ->assertSessionHasErrors('whatsapp');
        }
    }

    public function test_radio_group_errors_are_connected_to_each_choice(): void
    {
        $payload = $this->validPayload();
        unset($payload['holds_position'], $payload['origin_type'], $payload['is_newly_transferred']);

        $this->followingRedirects()
            ->actingAs($this->participant)
            ->from(route('participant.profile.edit'))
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

    public function test_position_tmt_and_echelon_are_required_only_when_participant_holds_position(): void
    {
        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'holds_position' => '1',
                'position_tmt' => '',
                'echelon' => '',
            ]))
            ->assertSessionHasErrors(['position_tmt', 'echelon']);

        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'holds_position' => '0',
                'position_tmt' => '',
                'echelon' => '',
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
                'institution_id' => $inactiveInstitution->id,
                'work_unit_id' => $otherUnit->id,
            ]))
            ->assertSessionHasErrors(['institution_id', 'work_unit_id']);
    }

    public function test_outside_origin_uses_manual_institution_and_work_unit_and_clears_references(): void
    {
        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'origin_type' => 'outside',
                'outside_institution_name' => 'Pemerintah Kabupaten Fakfak',
                'outside_work_unit_name' => 'Badan Kepegawaian Daerah',
            ]))
            ->assertSessionHasNoErrors();

        $profile = ParticipantProfile::firstOrFail();
        self::assertNull($profile->institution_id);
        self::assertNull($profile->work_unit_id);
        self::assertSame('Pemerintah Kabupaten Fakfak', $profile->outside_institution_name);
        self::assertSame('Badan Kepegawaian Daerah', $profile->outside_work_unit_name);

        $this->actingAs($this->participant)
            ->put(route('participant.profile.update'), $this->validPayload([
                'origin_type' => 'outside',
                'outside_institution_name' => '',
                'outside_work_unit_name' => '',
            ]))
            ->assertSessionHasErrors(['outside_institution_name', 'outside_work_unit_name']);
    }

    public function test_admin_cannot_access_participant_profile_routes(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('participant.profile.edit'))->assertForbidden();
        $this->actingAs($admin)->put(route('participant.profile.update'), $this->validPayload())->assertForbidden();
    }

    public function test_dashboard_links_to_profile_and_reports_completion_state(): void
    {
        $this->actingAs($this->participant)
            ->get(route('participant.dashboard'))
            ->assertOk()
            ->assertSee('Profil belum lengkap')
            ->assertSee(route('participant.profile.edit'));

        ParticipantProfile::factory()->for($this->participant, 'user')->create([
            'institution_id' => $this->institution->id,
            'work_unit_id' => $this->workUnit->id,
        ]);

        $this->actingAs($this->participant->fresh())
            ->get(route('participant.dashboard'))
            ->assertOk()
            ->assertSee('Profil lengkap');
    }

    public function test_sorong_profile_completeness_requires_active_matching_references(): void
    {
        $profile = ParticipantProfile::factory()->for($this->participant, 'user')->create([
            'institution_id' => $this->institution->id,
            'work_unit_id' => $this->workUnit->id,
        ]);
        self::assertTrue($profile->isComplete());

        $this->institution->update(['is_active' => false]);
        self::assertFalse($profile->isComplete());

        $this->institution->update(['is_active' => true]);
        $this->workUnit->update(['is_active' => false]);
        self::assertFalse($profile->isComplete());

        $otherInstitution = Institution::factory()->create();
        $this->workUnit->update([
            'is_active' => true,
            'institution_id' => $otherInstitution->id,
        ]);
        self::assertFalse($profile->isComplete());
    }

    public function test_participant_profile_does_not_allow_user_id_mass_assignment(): void
    {
        self::assertNotContains('user_id', (new ParticipantProfile)->getFillable());

        $profile = ParticipantProfile::factory()->for($this->participant, 'user')->create([
            'institution_id' => $this->institution->id,
            'work_unit_id' => $this->workUnit->id,
        ]);

        self::assertSame($this->participant->id, $profile->user_id);
    }

    /** @param array<string, mixed> $overrides */
    private function validPayload(array $overrides = []): array
    {
        return array_replace([
            'full_name' => 'Rina Kambu',
            'title' => 'S.E.',
            'birth_place' => 'Sorong',
            'birth_date' => '1990-01-01',
            'last_education' => 'S-1',
            'rank' => 'Penata Muda',
            'grade' => 'III/a',
            'rank_decree_number' => 'SK-123/2020',
            'rank_decree_date' => '2020-12-01',
            'rank_tmt' => '2021-01-01',
            'rank_decree_signatory' => 'Bupati Sorong',
            'position' => 'Analis Kepegawaian',
            'holds_position' => '1',
            'position_tmt' => '2022-01-01',
            'echelon' => 'IV/a',
            'origin_type' => 'sorong',
            'institution_id' => $this->institution->id,
            'work_unit_id' => $this->workUnit->id,
            'outside_institution_name' => '',
            'outside_work_unit_name' => '',
            'whatsapp' => '081234567890',
            'is_newly_transferred' => '0',
        ], $overrides);
    }
}
