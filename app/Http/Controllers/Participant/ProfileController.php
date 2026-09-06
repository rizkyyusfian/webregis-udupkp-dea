<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\UpdateProfileRequest;
use App\Models\Institution;
use App\Models\RegistrationPeriod;
use App\Models\WorkUnit;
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

    public function edit(Request $request): View
    {
        return view('participant.profile.edit', [
            'profile' => $request->user()->participantProfile,
            'institutions' => Institution::active()->orderBy('name')->get(),
            'workUnits' => WorkUnit::active()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $data = $request->normalized();

        DB::transaction(function () use ($request, $data): void {
            $user = $request->user();
            $user->participantProfile()->updateOrCreate([], $data);
            $user->update(['name' => DisplayName::combine($data['full_name'], $data['title'])]);
        });

        return redirect()->route('participant.profile.edit')
            ->with('status', 'Profil berhasil disimpan.');
    }
}
