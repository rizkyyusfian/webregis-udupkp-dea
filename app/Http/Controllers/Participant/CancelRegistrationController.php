<?php

namespace App\Http\Controllers\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\ApplicationStateMachine;
use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class CancelRegistrationController extends Controller
{
    public function __invoke(Request $request, Registration $registration, ApplicationStateMachine $machine): RedirectResponse
    {
        Gate::authorize('cancel', $registration);
        $registration->loadMissing('period');

        if (! $registration->period->isOpenAt(now())) {
            throw ValidationException::withMessages(['status' => 'Pengajuan hanya dapat dibatalkan selama periode registrasi masih terbuka.']);
        }

        $machine->transition($registration, ApplicationStatus::Cancelled, $request->user());

        return redirect()->route('participant.registrations.show', $registration)->with('status', 'Pengajuan telah dibatalkan. Riwayat tetap disimpan.');
    }
}
