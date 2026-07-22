<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function listUsers(int $perPage = 15): LengthAwarePaginator
    {
        return User::with('badge')->latest()->paginate($perPage);
    }

    public function createUser(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'] ?? UserRole::User,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return $user;
    }

    public function activateUser(User $user): User
    {
        $user->update(['is_active' => true]);
        return $user;
    }

    public function deactivateUser(User $user): User
    {
        $user->update(['is_active' => false]);
        return $user;
    }
}
