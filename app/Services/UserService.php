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

    /**
     * Met à jour le profil de l'utilisateur connecté.
     *
     * @throws \Illuminate\Validation\ValidationException si le mot de passe actuel est incorrect
     */
    public function updateProfile(User $user, array $data): User
    {
        $updates = [
            'name'  => $data['name'],
            'email' => $data['email'],
        ];

        // Changement de mot de passe — uniquement si new_password est fourni
        if (!empty($data['new_password'])) {
            if (!Hash::check($data['current_password'], $user->password)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'current_password' => ['Le mot de passe actuel est incorrect.'],
                ]);
            }
            $updates['password'] = Hash::make($data['new_password']);
        }

        $user->update($updates);
        return $user->fresh();
    }
}
