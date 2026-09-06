<?php

namespace App\Models;

use App\Domain\Applications\Enums\VerificationResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationItem extends Model
{
    protected $fillable = [
        'requirement_snapshot_key', 'document_upload_id', 'result', 'note',
        'administrator_id', 'verified_at',
    ];

    protected function casts(): array
    {
        return ['result' => VerificationResult::class, 'verified_at' => 'datetime'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(RegistrationSubmission::class, 'registration_submission_id');
    }

    public function documentUpload(): BelongsTo
    {
        return $this->belongsTo(DocumentUpload::class);
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administrator_id');
    }
}
