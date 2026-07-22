<?php

namespace App\Policies;

use App\Models\User;

class AccessLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
