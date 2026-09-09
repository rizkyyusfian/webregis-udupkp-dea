<?php

namespace App\Domain\Applications\Services;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\Registration;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApplicationStateMachine
{
    public function __construct(private readonly ApplicationNotificationService $notifications) {}

    /** @var array<string, list<ApplicationStatus>> */
    private const ALLOWED = [
        'draft' => [ApplicationStatus::Submitted, ApplicationStatus::Cancelled],
        'submitted' => [ApplicationStatus::RevisionRequired, ApplicationStatus::Verified, ApplicationStatus::Ineligible, ApplicationStatus::Cancelled],
        'revision_required' => [ApplicationStatus::Resubmitted],
        'resubmitted' => [ApplicationStatus::RevisionRequired, ApplicationStatus::Verified, ApplicationStatus::Ineligible, ApplicationStatus::Cancelled],
    ];

    public function transition(
        Registration $registration,
        ApplicationStatus $target,
        User $actor,
        ?string $reason = null,
    ): StatusHistory {
        return DB::transaction(function () use ($registration, $target, $actor, $reason): StatusHistory {
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            $from = $locked->status;

            if (! in_array($target, self::ALLOWED[$from->value] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status pengajuan tidak diperbolehkan.']);
            }

            if (! $this->actorMayTransition($locked, $from, $target, $actor)) {
                abort(403);
            }

            $reason = filled($reason) ? trim($reason) : null;
            $requiresReason = $target === ApplicationStatus::RevisionRequired
                || $target === ApplicationStatus::Ineligible
                || ($target === ApplicationStatus::Cancelled && $actor->peran === UserRole::Admin);

            if ($requiresReason && $reason === null) {
                throw ValidationException::withMessages(['reason' => 'Alasan wajib diisi untuk perubahan status ini.']);
            }

            if ($reason !== null && mb_strlen($reason) > 2000) {
                throw ValidationException::withMessages(['reason' => 'Alasan tidak boleh melebihi 2000 karakter.']);
            }

            $locked->update(['status' => $target]);

            $history = $locked->statusHistories()->create([
                'status_asal' => $from,
                'status_tujuan' => $target,
                'pelaku_id' => $actor->id,
                'alasan' => $reason,
                'diubah_pada' => now(),
            ]);

            $this->notifications->statusChanged($locked, $target);

            return $history;
        }, 3);
    }

    private function actorMayTransition(
        Registration $registration,
        ApplicationStatus $from,
        ApplicationStatus $target,
        User $actor,
    ): bool {
        if ($actor->peran === UserRole::Admin) {
            return ! ($from === ApplicationStatus::Draft && $target === ApplicationStatus::Submitted)
                && ! ($from === ApplicationStatus::RevisionRequired && $target === ApplicationStatus::Resubmitted);
        }

        if ($actor->peran !== UserRole::Participant || $registration->peserta_id !== $actor->id) {
            return false;
        }

        return ($from === ApplicationStatus::Draft && in_array($target, [ApplicationStatus::Submitted, ApplicationStatus::Cancelled], true))
            || ($from === ApplicationStatus::Submitted && $target === ApplicationStatus::Cancelled)
            || ($from === ApplicationStatus::RevisionRequired && $target === ApplicationStatus::Resubmitted);
    }
}
