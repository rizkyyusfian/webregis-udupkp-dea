<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\ExpireIdleSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_logout_invalidates_authenticated_session(): void
    {
        $participant = User::factory()->participant()->create();

        $response = $this->actingAs($participant)
            ->withSession([
                'authenticated_at' => now()->timestamp,
                'last_activity_at' => now()->timestamp,
                'sensitive' => 'value',
            ])
            ->post(route('logout'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertNull(session('sensitive'));
    }

    public function test_session_expires_after_sixty_minutes_of_inactivity(): void
    {
        Carbon::setTestNow('2026-09-05 12:00:00');
        $participant = User::factory()->participant()->create();

        $this->actingAs($participant)
            ->withSession([
                'authenticated_at' => now()->subHours(2)->timestamp,
                'last_activity_at' => now()->subMinutes(61)->timestamp,
            ])
            ->get(route('participant.dashboard'))
            ->assertRedirect(route('participant.login'))
            ->assertSessionHas('status', 'Sesi Anda berakhir karena tidak aktif selama 60 menit. Silakan masuk kembali.');

        $this->assertGuest();
    }

    public function test_authenticated_session_without_absolute_login_marker_fails_closed(): void
    {
        $participant = User::factory()->participant()->create();

        $this->actingAs($participant)
            ->withSession(['last_activity_at' => now()->timestamp])
            ->get(route('participant.dashboard'))
            ->assertRedirect(route('participant.login'))
            ->assertSessionHas('status', 'Sesi Anda tidak valid. Silakan masuk kembali.');

        $this->assertGuest();
    }

    public function test_session_expires_after_twelve_absolute_hours(): void
    {
        Carbon::setTestNow('2026-09-05 12:00:00');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession([
                'authenticated_at' => now()->subHours(12)->subSecond()->timestamp,
                'last_activity_at' => now()->subMinute()->timestamp,
            ])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('status', 'Sesi Anda telah mencapai batas waktu 12 jam. Silakan masuk kembali.');

        $this->assertGuest();
    }

    public function test_active_session_updates_last_activity_time(): void
    {
        Carbon::setTestNow('2026-09-05 12:00:00');
        $participant = User::factory()->participant()->create();

        $this->actingAs($participant)
            ->withSession([
                'authenticated_at' => now()->subHour()->timestamp,
                'last_activity_at' => now()->subMinutes(20)->timestamp,
            ])
            ->get(route('participant.dashboard'))
            ->assertOk();

        $this->assertSame(now()->timestamp, session('last_activity_at'));
    }

    public function test_database_session_last_activity_is_authoritative(): void
    {
        Carbon::setTestNow('2026-09-05 12:00:00');
        config(['session.driver' => 'database']);
        app('session')->forgetDrivers();

        $participant = User::factory()->participant()->create([
            'nip' => '199001012020121001',
            'password' => Hash::make('Aman12345'),
        ]);

        $this->post(route('participant.login.store'), [
            'nip' => '199001012020121001',
            'password' => 'Aman12345',
        ])->assertRedirect(route('participant.dashboard'));

        $sessionId = session()->getId();
        $this->assertNotNull($sessionId);
        $this->assertDatabaseHas('sessions', [
            'id' => $sessionId,
            'user_id' => User::query()->where('nip', '199001012020121001')->value('id'),
        ]);

        DB::table('sessions')->where('id', $sessionId)->update([
            'last_activity' => now()->subMinutes(61)->timestamp,
        ]);

        $session = app('session')->driver();
        $session->setId($sessionId);
        $session->start();
        $request = Request::create(route('participant.dashboard'));
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $participant);
        $response = (new ExpireIdleSession)->handle($request, fn () => response('not reached'));

        $this->assertTrue($response->isRedirect(route('participant.login')));
        $this->assertSame(
            'Sesi Anda berakhir karena tidak aktif selama 60 menit. Silakan masuk kembali.',
            $session->get('status'),
        );
    }
}
