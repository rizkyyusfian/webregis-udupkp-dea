<?php

namespace App\Http\Controllers\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\SubmissionPdfData;
use App\Http\Controllers\Controller;
use App\Models\Registration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

final class RegistrationProofPdfController extends Controller
{
    public function __invoke(Registration $registration, SubmissionPdfData $dataService): Response
    {
        abort_unless($registration->participant_id === request()->user()->id, 403);
        abort_unless($registration->status === ApplicationStatus::Verified, 404);

        $registration->loadMissing(['period', 'category', 'upkpLevel']);
        $submission = $registration->submissions()->latest('sequence')->firstOrFail();
        $data = $dataService->proof($registration, $submission);

        return Pdf::loadView('pdf.registration-proof', $data)
            ->setPaper('a4')
            ->stream('bukti-registrasi-'.$registration->code.'.pdf');
    }
}
