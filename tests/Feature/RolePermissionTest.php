<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_normal_user_cannot_access_admin_users_route(): void
    {
        $normalUser = User::create([
            'name' => 'Normal User',
            'email' => 'user@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        Sanctum::actingAs($normalUser);

        $response = $this->getJson('/api/users');

        $response->assertStatus(403);
    }

    public function test_normal_user_cannot_access_admin_access_logs_route(): void
    {
        $normalUser = User::create([
            'name' => 'Normal User',
            'email' => 'user@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        Sanctum::actingAs($normalUser);

        $response = $this->getJson('/api/access-logs');

        $response->assertStatus(403);
    }

    public function test_admin_can_access_admin_users_route(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);
    }
}
