<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChangePasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        DB::transaction(function () use ($request, $user): void {
            $user->update(['password' => $request->validated('password'), 'wajib_ganti_password' => false, 'password_diubah_pada' => now()]);
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            }
        });
        $request->session()->regenerate();

        return redirect()->route($user->peran->value === 'admin' ? 'admin.dashboard' : 'participant.dashboard')->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
