<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\ApplicationNotificationService;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\Consent;
use App\Models\InAppNotification;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class ConsentAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_registration_records_privacy_consent_version_time_and_account(): void
    {
        $response = $this->post(route('participant.register.store'), [
            'nip' => '199001012020121001', 'password' => 'Rahasia!Demo123', 'password_confirmation' => 'Rahasia!Demo123', 'privacy_consent' => '1',
        ]);
        $response->assertRedirect(route('participant.dashboard'));
        $user = User::where('nip', '199001012020121001')->firstOrFail();
        $consent = Consent::where('pengguna_id', $user->id)->where('jenis', 'privacy')->firstOrFail();
        self::assertSame('1.0', $consent->versi_teks);
        self::assertNotNull($consent->disetujui_pada);
    }

    public function test_status_notification_is_internal_status_specific_and_owned(): void
    {
        Mail::fake();
        $owner = User::factory()->participant()->create();
        $other = User::factory()->participant()->create();
        $registration = Registration::factory()->for($owner, 'participant')->create();
        app(ApplicationNotificationService::class)->statusChanged($registration, ApplicationStatus::RevisionRequired);
        $notification = InAppNotification::firstOrFail();

        self::assertSame('revision_required', $notification->jenis);
        self::assertStringContainsString('catatan Administrator BKDD', $notification->pesan);
        Mail::assertNothingSent();
        $this->actingAs($other)->patch(route('participant.notifications.read', $notification))->assertForbidden();
        $this->actingAs($owner)->patch(route('participant.notifications.read', $notification))->assertRedirect();
        self::assertNotNull($notification->fresh()->dibaca_pada);
    }

    public function test_privacy_page_explains_local_storage_correction_and_no_third_party_sharing(): void
    {
        $response = $this->get(route('privacy'))->assertOk();
        $response->assertSee('disimpan secara lokal')->assertSee('tidak mengirim data')->assertSee('koreksi NIP')->assertSee('BKDD Kabupaten Sorong');
        self::assertStringNotContainsString('googletagmanager', strtolower($response->getContent()));
        self::assertStringNotContainsString('analytics', strtolower($response->getContent()));
    }
}
