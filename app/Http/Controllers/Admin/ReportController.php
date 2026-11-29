<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Reports\Services\ApplicationReportQuery;
use App\Exports\ApplicationReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApplicationReportRequest;
use App\Models\ExamCategory;
use App\Models\Registration;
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

        return view('admin.reports.index', [
            'applications' => $query->paginate(25)->withQueryString(),
            'periods' => RegistrationPeriod::query()->latest('dibuka_pada')->get(),
            'categories' => ExamCategory::query()->orderBy('urutan')->get(),
            'levels' => UpkpLevel::query()->orderBy('urutan')->get(),
            'statuses' => ApplicationStatus::cases(),
        ]);
    }

    public function detail(Registration $registration): View
    {
        $registration->load(['period', 'category', 'upkpLevel', 'participant.participantProfile.institution', 'participant.participantProfile.workUnit', 'latestSubmission']);

        return view('admin.applications.review', [
            'registration' => $registration,
            'submission' => $registration->latestSubmission,
            'readOnly' => true,
        ]);
    }

    public function excel(ApplicationReportRequest $request, ApplicationReportQuery $reports, ApplicationReportExport $export): StreamedResponse
    {
        $filters = $request->validated();
        $pendaftaran = $reports->fromFilters($filters)->get();
        $rows = $reports->rows($pendaftaran);
        $workbook = $export->build($rows, $reports->summarize($pendaftaran));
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
        $pendaftaran = $reports->fromFilters($filters)->get();
        $rows = $reports->rows($pendaftaran);
        $this->recordExport($request, 'pdf', $filters, $rows->count());

        $response = Pdf::loadView('pdf.application-list', [
            'rows' => $rows,
            'summary' => $reports->summarize($pendaftaran),
            'generatedAt' => now()->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT',
        ])->setPaper('a4', 'landscape')->stream('laporan-registrasi-ud-upkp.pdf');
        $response->headers->set('X-Report-Row-Count', (string) $rows->count());

        return $response;
    }

    /** @param array<string, mixed> $filters */
    private function recordExport(ApplicationReportRequest $request, string $format, array $filters, int $rowCount): void
    {
        Log::info('Laporan registrasi diekspor.', [
            'pelaku_id' => $request->user()->id,
            'format' => $format,
            'filters' => $filters,
            'row_count' => $rowCount,
        ]);
    }
}
