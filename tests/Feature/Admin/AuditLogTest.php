<?php

namespace Tests\Feature\Admin;

use App\Domain\Audit\Services\AuditLogger;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\ActivityLog;
use App\Models\PublicContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use LogicException;
use Tests\TestCase;

final class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_logger_redacts_secrets_and_logs_are_immutable(): void
    {
        $admin = User::factory()->admin()->create();
        $log = app(AuditLogger::class)->record($admin, 'test.secret', $admin, ['password' => 'rahasia', 'safe' => 'nilai']);
        self::assertSame('[DIHAPUS]', $log->changes['password']);
        self::assertSame('nilai', $log->changes['safe']);
        $this->expectException(LogicException::class);
        $log->update(['action' => 'changed']);
    }

    public function test_successful_failed_login_and_admin_mutation_are_audited(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin-demo', 'password' => 'Rahasia!12345']);
        $this->post(route('admin.login.store'), ['username' => 'admin-demo', 'password' => 'salah'])->assertSessionHasErrors('credentials');
        $this->post(route('admin.login.store'), ['username' => 'admin-demo', 'password' => 'Rahasia!12345'])->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.content.store'), ['key' => 'announcement', 'title' => 'Info', 'is_active' => 1])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'admin.login_failed']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'admin.login_succeeded', 'actor_id' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'admin.content.store', 'actor_id' => $admin->id]);
    }

    public function test_audit_screen_is_admin_only_filterable_and_has_no_write_routes(): void
    {
        $admin = User::factory()->admin()->create();
        $participant = User::factory()->participant()->create();
        ActivityLog::create(['actor_id' => $admin->id, 'action' => 'visible.action', 'subject_type' => PublicContent::class, 'subject_id' => 99, 'changes' => []]);
        $this->actingAs($participant)->get(route('admin.audit.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.audit.index', ['action' => 'visible']))->assertOk()->assertSee('visible.action')->assertSee('hanya dapat dibaca');
        self::assertFalse(Route::has('admin.audit.destroy'));
    }
}
