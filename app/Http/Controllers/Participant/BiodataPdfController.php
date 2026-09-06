<?php

namespace App\Http\Controllers\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\SubmissionPdfData;
use App\Http\Controllers\Controller;
use App\Models\Registration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

final class BiodataPdfController extends Controller
{
    public function __invoke(Registration $registration, SubmissionPdfData $dataService): Response
    {
        abort_unless($registration->participant_id === request()->user()->id, 403);
        abort_if($registration->status === ApplicationStatus::Draft, 404);

        $registration->loadMissing(['category', 'upkpLevel']);
        $submission = $registration->submissions()->latest('sequence')->firstOrFail();
        $data = $dataService->biodata($registration, $submission);

        return Pdf::loadView($data['view'], $data)
            ->setPaper('a4')
            ->stream('biodata-peserta.pdf');
    }
}
