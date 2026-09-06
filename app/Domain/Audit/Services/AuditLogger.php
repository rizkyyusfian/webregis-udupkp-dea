<?php

namespace App\Domain\Audit\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class AuditLogger
{
    private const REDACTED_KEYS = ['password', 'password_confirmation', 'temporary_password', 'file', 'document', 'contents', 'payload'];

    /** @param array<string, mixed> $changes */
    public function record(?User $actor, string $action, ?Model $subject = null, array $changes = []): ActivityLog
    {
        return ActivityLog::create([
            'actor_id' => $actor?->id,
            'action' => mb_substr($action, 0, 120),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'changes' => $this->sanitize($changes),
            'ip_address' => request()?->ip(),
        ]);
    }

    /** @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    private function sanitize(array $values): array
    {
        $safe = [];
        foreach ($values as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED_KEYS, true)) {
                $safe[$key] = '[DIHAPUS]';
            } elseif (is_array($value)) {
                $safe[$key] = $this->sanitize($value);
            } elseif (is_scalar($value) || $value === null) {
                $safe[$key] = is_string($value) ? mb_substr($value, 0, 2000) : $value;
            }
        }

        return $safe;
    }
}
