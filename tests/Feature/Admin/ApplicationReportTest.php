<?php

namespace Tests\Feature\Admin;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Reports\Events\ReportExported;
use App\Exports\ApplicationReportExport;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

final class ApplicationReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_screen_excel_and_pdf_share_the_same_filtered_result(): void
    {
        [$admin, $included, $excluded] = $this->scenario();
        $filters = ['period_id' => $included->period_id, 'status' => ApplicationStatus::Verified->value];

        $screen = $this->actingAs($admin)->get(route('admin.reports.index', $filters));
        $excel = $this->get(route('admin.reports.excel', $filters));
        $pdf = $this->get(route('admin.reports.pdf', $filters));

        $screen->assertOk()->assertSee($included->code)->assertDontSee($excluded->code)->assertSee('1 pengajuan');
        $excel->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        self::assertSame('1', $excel->headers->get('X-Report-Row-Count'));
        self::assertSame('1', $pdf->headers->get('X-Report-Row-Count'));
        self::assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_excel_has_combined_name_typed_dates_and_formula_safe_text_without_payment_fields(): void
    {
        [$admin, $registration] = $this->scenario(riskyName: true);
        $response = $this->actingAs($admin)->get(route('admin.reports.excel', ['period_id' => $registration->period_id]));
        $path = tempnam(sys_get_temp_dir(), 'report-xlsx-');
        file_put_contents($path, $response->streamedContent());
        $workbook = IOFactory::load($path);
        @unlink($path);
        $sheet = $workbook->getSheetByName('Data Peserta');
        $headers = $sheet->rangeToArray('A1:L1')[0];

        self::assertNotContains('Biaya', $headers);
        self::assertNotContains('Pembayaran', $headers);
        self::assertSame($registration->code, $sheet->getCell('B2')->getValue());
        self::assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        self::assertStringStartsWith("'=HYPERLINK", $sheet->getCell('C2')->getValue());
        self::assertSame(DataType::TYPE_STRING, $sheet->getCell('D2')->getDataType());
        self::assertSame(18, strlen($sheet->getCell('D2')->getValue()));
        self::assertTrue(is_numeric($sheet->getCell('K2')->getValue()));
        self::assertSame('dd-mm-yyyy hh:mm', $sheet->getStyle('K2')->getNumberFormat()->getFormatCode());
        self::assertSame(1, $workbook->getSheetByName('Ringkasan')->getCell('B3')->getValue());
    }

    public function test_excel_neutralizes_every_formula_prefix(): void
    {
        $rows = collect(['=SUM(1,1)', '+CMD', '-2+3', '@HYPERLINK("x")'])->map(fn (string $name, int $index): array => [
            'code' => 'REG-'.$index,
            'display_name' => $name,
            'nip' => str_repeat((string) ($index + 1), 18),
            'institution' => 'Instansi',
            'work_unit' => 'Unit',
            'period' => 'Periode',
            'category' => 'Kategori',
            'level' => null,
            'status' => 'Diajukan',
            'submitted_at' => now(),
            'submission_sequence' => 1,
        ]);
        $summary = ['total' => 4, 'categories' => [], 'levels' => [], 'institutions' => [], 'statuses' => []];
        $sheet = app(ApplicationReportExport::class)->build($rows, $summary)->getSheetByName('Data Peserta');

        foreach (range(2, 5) as $row) {
            self::assertStringStartsWith("'", $sheet->getCell("C{$row}")->getValue());
            self::assertSame(DataType::TYPE_STRING, $sheet->getCell("C{$row}")->getDataType());
        }
    }

    public function test_exports_record_structured_local_audit_context(): void
    {
        [$admin, $registration] = $this->scenario();
        Event::fake([ReportExported::class]);

        $this->actingAs($admin)->get(route('admin.reports.pdf', ['period_id' => $registration->period_id]))->assertOk();
        Event::assertDispatched(ReportExported::class);
        $event = Event::dispatched(ReportExported::class)->first()[0];
        self::assertSame($admin->id, $event->actorId);
        self::assertSame('pdf', $event->format);
        self::assertSame(['period_id' => (string) $registration->period_id], $event->filters);
        self::assertSame(1, $event->rowCount);
    }

    public function test_reports_are_admin_only_and_validation_is_shared(): void
    {
        [$admin] = $this->scenario();
        $participant = User::factory()->participant()->create();

        foreach (['admin.reports.index', 'admin.reports.excel', 'admin.reports.pdf'] as $route) {
            $this->actingAs($participant)->get(route($route))->assertForbidden();
            $this->actingAs($admin)->get(route($route, ['submitted_from' => '2026-09-05', 'submitted_to' => '2026-09-01']))->assertSessionHasErrors('submitted_to');
        }
    }

    /** @return array{User, Registration, Registration} */
    private function scenario(bool $riskyName = false): array
    {
        $admin = User::factory()->admin()->create();
        $period = RegistrationPeriod::factory()->create(['name' => 'Periode Laporan']);
        $otherPeriod = RegistrationPeriod::factory()->create(['name' => 'Periode Lain']);
        $category = ExamCategory::factory()->create(['code' => 'ud-i', 'name' => 'Ujian Dinas Tingkat I']);
        $included = $this->registration($period, $category, ApplicationStatus::Verified, $riskyName ? '=HYPERLINK("https://invalid.test")' : 'Maria Kambu');
        $excluded = $this->registration($otherPeriod, $category, ApplicationStatus::Submitted, 'Yohanis Malak');

        return [$admin, $included, $excluded];
    }

    private function registration(RegistrationPeriod $period, ExamCategory $category, ApplicationStatus $status, string $name): Registration
    {
        $participant = User::factory()->participant()->create(['nip' => fake()->unique()->numerify('1#################')]);
        ParticipantProfile::factory()->for($participant, 'user')->create(['full_name' => $name, 'title' => 'S.E.']);

        return Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
            'status' => $status,
            'code' => fake()->unique()->bothify('UD1-2026-####'),
            'code_sequence' => fake()->unique()->numberBetween(1, 9999),
            'submitted_at' => '2026-09-01 01:30:00',
        ]);
    }
}
