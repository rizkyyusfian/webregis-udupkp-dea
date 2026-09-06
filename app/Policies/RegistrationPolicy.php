<?php

namespace App\Policies;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\Registration;
use App\Models\User;

final class RegistrationPolicy
{
    public function cancel(User $user, Registration $registration): bool
    {
        return $user->role === UserRole::Participant
            && $registration->participant_id === $user->id
            && in_array($registration->status, [ApplicationStatus::Draft, ApplicationStatus::Submitted], true);
    }
}
