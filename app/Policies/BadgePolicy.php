<?php

namespace App\Policies;

use App\Models\Badge;
use App\Models\User;

class BadgePolicy
{
    public function view(User $user, Badge $badge): bool
    {
        return $user->isAdmin() || $user->id === $badge->user_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function disable(User $user, Badge $badge): bool
    {
        return $user->isAdmin();
    }

    public function reactivate(User $user, Badge $badge): bool
    {
        return $user->isAdmin();
    }

    public function renew(User $user, Badge $badge): bool
    {
        return $user->isAdmin();
    }
}
