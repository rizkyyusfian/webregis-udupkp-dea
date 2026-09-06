<?php

namespace App\Domain\Accounts\Enums;

enum UserRole: string
{
    case Participant = 'participant';
    case Admin = 'admin';
}
