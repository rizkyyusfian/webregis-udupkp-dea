<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Reports\Events\ReportExported;
use App\Domain\Reports\Services\ApplicationReportQuery;
use App\Exports\ApplicationReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApplicationReportRequest;
use App\Models\ExamCategory;
use App\Models\RegistrationPeriod;
use App\Models\UpkpLevel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportController extends Controller
{
    public function index(ApplicationReportRequest $request, ApplicationReportQuery $reports): View
    {
        $filters = $request->validated();
        $query = $reports->fromFilters($filters);
        $summary = $reports->summarize((clone $query)->get());

        return view('admin.reports.index', [
            'applications' => $query->paginate(25)->withQueryString(),
            'summary' => $summary,
            'periods' => RegistrationPeriod::query()->latest('opens_at')->get(),
            'categories' => ExamCategory::query()->orderBy('sort_order')->get(),
            'levels' => UpkpLevel::query()->orderBy('sort_order')->get(),
            'statuses' => ApplicationStatus::cases(),
        ]);
    }

    public function excel(ApplicationReportRequest $request, ApplicationReportQuery $reports, ApplicationReportExport $export): StreamedResponse
    {
        $filters = $request->validated();
        $registrations = $reports->fromFilters($filters)->get();
        $rows = $reports->rows($registrations);
        $workbook = $export->build($rows, $reports->summarize($registrations));
        $this->recordExport($request, 'xlsx', $filters, $rows->count());

        return response()->streamDownload(function () use ($workbook): void {
            (new Xlsx($workbook))->save('php://output');
            $workbook->disconnectWorksheets();
        }, 'laporan-registrasi-ud-upkp.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Report-Row-Count' => (string) $rows->count(),
        ]);
    }

    public function pdf(ApplicationReportRequest $request, ApplicationReportQuery $reports): Response
    {
        $filters = $request->validated();
        $registrations = $reports->fromFilters($filters)->get();
        $rows = $reports->rows($registrations);
        $this->recordExport($request, 'pdf', $filters, $rows->count());

        $response = Pdf::loadView('pdf.application-list', [
            'rows' => $rows,
            'summary' => $reports->summarize($registrations),
            'generatedAt' => now()->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT',
        ])->setPaper('a4', 'landscape')->stream('laporan-registrasi-ud-upkp.pdf');
        $response->headers->set('X-Report-Row-Count', (string) $rows->count());

        return $response;
    }

    /** @param array<string, mixed> $filters */
    private function recordExport(ApplicationReportRequest $request, string $format, array $filters, int $rowCount): void
    {
        event(new ReportExported($request->user()->id, $format, $filters, $rowCount));

        Log::info('Laporan registrasi diekspor.', [
            'actor_id' => $request->user()->id,
            'format' => $format,
            'filters' => $filters,
            'row_count' => $rowCount,
        ]);
    }
}
