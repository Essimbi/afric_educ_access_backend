<?php

namespace App\Enums;

enum AccessResult: string
{
    case Valid = 'valid';
    case Invalid = 'invalid';
    case Expired = 'expired';
    case BadgeDisabled = 'badge_disabled';
    case UserDisabled = 'user_disabled';
    case Unknown = 'unknown';
}
