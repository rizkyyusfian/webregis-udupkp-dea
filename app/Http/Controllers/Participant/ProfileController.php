<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\UpdateProfileRequest;
use App\Models\RegistrationPeriod;
use App\Models\ParticipantProfile;
use App\Models\User;
use App\Support\DisplayName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class ProfileController extends Controller
{
    public function dashboard(Request $request): View
    {
        return view('participant.dashboard', [
            'profile' => $request->user()->participantProfile,
            'activePeriod' => RegistrationPeriod::active()->first(),
            'notifications' => $request->user()->inAppNotifications()->latest()->limit(10)->get(),
            'registrations' => $request->user()->registrations()->with(['period', 'category', 'upkpLevel'])->latest()->get(),
        ]);
    }

    public function edit(): RedirectResponse
    {
        return redirect()->to(route('participant.registrations.create').'#data-peserta');
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $participant = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $data = array_intersect_key($request->normalized(), array_flip(ParticipantProfile::PROFILE_FIELDS));
            $participant->participantProfile()->updateOrCreate([], $data);
            $participant->update(['name' => DisplayName::combine($data['full_name'], $data['title'])]);
        });

        return redirect()->route('participant.profile.edit')->with('status', 'Data peserta berhasil disimpan.');
    }
}
