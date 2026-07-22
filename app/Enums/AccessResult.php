<?php

namespace App\Enums;

enum AccessResult: string
{
    case Valid = 'valid';
    case Invalid = 'invalid';
    case Expired = 'expired';
    case Disabled = 'disabled';
    case Unknown = 'unknown';
}
