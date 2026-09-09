<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Accounts\Services\AdminAccountService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CorrectParticipantNipRequest;
use App\Http\Requests\Admin\ResetParticipantPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParticipantAccountController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $participants = User::query()->where('peran', UserRole::Participant)
            ->with('participantProfile')->when($search, fn ($q) => $q->where(fn ($inner) => $inner->where('nip', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.participants.index', compact('participants', 'search'));
    }

    public function resetPassword(ResetParticipantPasswordRequest $request, User $participant, AdminAccountService $service): RedirectResponse
    {
        $service->resetPassword($participant, $request->validated('temporary_password'), $request->user());

        return back()->with('status', 'Kata sandi sementara telah ditetapkan. Peserta wajib menggantinya setelah masuk.');
    }

    public function correctNip(CorrectParticipantNipRequest $request, User $participant, AdminAccountService $service): RedirectResponse
    {
        $service->correctNip($participant, $request->validated('nip'), $request->validated('reason'), $request->user());

        return back()->with('status', 'NIP peserta berhasil dikoreksi dan sesi aktifnya dihentikan.');
    }

    public function deactivate(Request $request, User $participant, AdminAccountService $service): RedirectResponse
    {
        $service->setActive($participant, false, $request->user());

        return back()->with('status', 'Akun peserta dinonaktifkan.');
    }

    public function activate(Request $request, User $participant, AdminAccountService $service): RedirectResponse
    {
        $service->setActive($participant, true, $request->user());

        return back()->with('status', 'Akun peserta diaktifkan.');
    }
}
