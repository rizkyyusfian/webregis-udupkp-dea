<?php

namespace Tests\Feature\Admin;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_summarizes_non_draft_registrations_and_action_queue(): void
    {
        $this->withoutMiddleware(ExpireIdleSession::class);
        $admin = User::factory()->admin()->create(['must_change_password' => false]);
        $period = RegistrationPeriod::factory()->create();
        $category = ExamCategory::factory()->create(['code' => 'ud-i']);

        foreach (ApplicationStatus::cases() as $status) {
            Registration::factory()->create([
                'period_id' => $period->id,
                'category_id' => $category->id,
                'status' => $status,
                'submitted_at' => $status === ApplicationStatus::Draft ? null : now(),
            ]);
        }

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('summary', function (array $summary): bool {
                return $summary['totals']['all'] === 7
                    && $summary['totals']['submitted'] === 2
                    && $summary['totals']['under_review'] === 1
                    && $summary['totals']['revision_required'] === 1
                    && $summary['totals']['verified'] === 1
                    && $summary['totals']['needs_action'] === 3
                    && $summary['queue']->count() === 3;
            })
            ->assertSee('Ringkasan operasional')
            ->assertSee('Perlu ditindaklanjuti')
            ->assertSee('Kategori ujian')
            ->assertSee('Jenjang UPKP')
            ->assertSee('OPD / instansi');
    }
}
