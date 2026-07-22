<?php

namespace App\Enums;

enum BadgeStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Disabled = 'disabled';
}
