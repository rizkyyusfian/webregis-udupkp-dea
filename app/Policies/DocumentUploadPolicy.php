<?php

namespace App\Policies;

use App\Domain\Accounts\Enums\UserRole;
use App\Models\DocumentUpload;
use App\Models\User;

final class DocumentUploadPolicy
{
    public function view(User $user, DocumentUpload $document): bool
    {
        return $user->role === UserRole::Admin || $user->id === $document->owner_id;
    }
}
