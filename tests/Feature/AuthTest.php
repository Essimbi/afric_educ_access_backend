<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@africeduc.org',
            'password' => Hash::make('secret123'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@africeduc.org',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email', 'role', 'is_active'],
                'access_token',
                'token_type',
            ]);
    }

    public function test_user_cannot_login_with_incorrect_password(): void
    {
        User::create([
            'name' => 'Test User',
            'email' => 'test@africeduc.org',
            'password' => Hash::make('secret123'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@africeduc.org',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_deactivated_user_cannot_login(): void
    {
        User::create([
            'name' => 'Disabled User',
            'email' => 'disabled@africeduc.org',
            'password' => Hash::make('secret123'),
            'role' => UserRole::User,
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'disabled@africeduc.org',
            'password' => 'secret123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }
}
