<?php

namespace App\Domain\Accounts\Services;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Audit\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class AdminAccountService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function resetPassword(User $participant, string $temporaryPassword, User $admin): void
    {
        DB::transaction(function () use ($participant, $temporaryPassword, $admin): void {
            $locked = $this->participant($participant);
            $locked->update(['password' => Hash::make($temporaryPassword), 'must_change_password' => true, 'password_changed_at' => now()]);
            $this->invalidateSessions($locked);
            $this->audit->record($admin, 'participant.password_reset', $locked, ['must_change_password' => true]);
        });
    }

    public function correctNip(User $participant, string $newNip, string $reason, User $admin): void
    {
        DB::transaction(function () use ($participant, $newNip, $reason, $admin): void {
            $locked = $this->participant($participant);
            $newNip = trim($newNip);
            if (! preg_match('/^\d{18}$/', $newNip) || User::where('nip', $newNip)->whereKeyNot($locked->id)->exists()) {
                throw ValidationException::withMessages(['nip' => 'NIP harus tepat 18 digit dan belum digunakan.']);
            }
            if (blank(trim($reason))) {
                throw ValidationException::withMessages(['reason' => 'Alasan koreksi NIP wajib diisi.']);
            }
            $oldNip = $locked->nip;
            $locked->update(['nip' => $newNip]);
            $this->invalidateSessions($locked);
            $this->audit->record($admin, 'participant.nip_corrected', $locked, ['old_nip' => $oldNip, 'new_nip' => $newNip, 'reason' => trim($reason)]);
        });
    }

    public function setActive(User $participant, bool $active, User $admin): void
    {
        DB::transaction(function () use ($participant, $active, $admin): void {
            $locked = $this->participant($participant);
            $locked->update(['is_active' => $active]);
            if (! $active) {
                $this->invalidateSessions($locked);
            }
            $this->audit->record($admin, $active ? 'participant.activated' : 'participant.deactivated', $locked);
        });
    }

    private function participant(User $user): User
    {
        $locked = User::lockForUpdate()->findOrFail($user->id);
        abort_unless($locked->role === UserRole::Participant, 422);

        return $locked;
    }

    private function invalidateSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->setRememberToken(null);
        $user->save();
    }
}
