<?php

namespace App\Domain\Accounts\Services;

use App\Domain\Accounts\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class AdminAccountService
{
    public function resetPassword(User $participant, string $temporaryPassword, User $admin): void
    {
        DB::transaction(function () use ($participant, $temporaryPassword): void {
            $locked = $this->participant($participant);
            $locked->update(['password' => Hash::make($temporaryPassword), 'wajib_ganti_password' => true, 'password_diubah_pada' => now()]);
            $this->invalidateSessions($locked);
        });
    }

    public function correctNip(User $participant, string $newNip, string $reason, User $admin): void
    {
        DB::transaction(function () use ($participant, $newNip, $reason): void {
            $locked = $this->participant($participant);
            $newNip = trim($newNip);
            if (! preg_match('/^\d{18}$/', $newNip) || User::where('nip', $newNip)->whereKeyNot($locked->id)->exists()) {
                throw ValidationException::withMessages(['nip' => 'NIP harus tepat 18 digit dan belum digunakan.']);
            }
            if (blank(trim($reason))) {
                throw ValidationException::withMessages(['reason' => 'Alasan koreksi NIP wajib diisi.']);
            }
            $locked->update(['nip' => $newNip]);
            $this->invalidateSessions($locked);
        });
    }

    public function setActive(User $participant, bool $active, User $admin): void
    {
        DB::transaction(function () use ($participant, $active): void {
            $locked = $this->participant($participant);
            $locked->update(['aktif' => $active]);
            if (! $active) {
                $this->invalidateSessions($locked);
            }
        });
    }

    private function participant(User $user): User
    {
        $locked = User::lockForUpdate()->findOrFail($user->id);
        abort_unless($locked->peran === UserRole::Participant, 422);

        return $locked;
    }

    private function invalidateSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->setRememberToken(null);
        $user->save();
    }
}
