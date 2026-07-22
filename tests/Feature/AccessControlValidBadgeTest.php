<?php

namespace Tests\Feature;

use App\Enums\AccessResult;
use App\Enums\BadgeStatus;
use App\Enums\UserRole;
use App\Models\Badge;
use App\Models\User;
use App\Services\BadgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccessControlValidBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_badge_verification_returns_valid_result(): void
    {
        $admin = User::create([
            'name' => 'Admin Controller',
            'email' => 'admin@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Active Student',
            'email' => 'active@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $badge = Badge::create([
            'user_id' => $user->id,
            'badge_uid' => '11111111-2222-3333-4444-555555555555',
            'status' => BadgeStatus::Active,
            'expires_at' => now()->addYear(),
        ]);

        /** @var BadgeService $badgeService */
        $badgeService = app(BadgeService::class);
        $signedToken = $badgeService->generateSignedToken($badge->badge_uid);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/access/verify', [
            'token' => $signedToken,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'result' => 'valid',
                'message' => 'Accès autorisé.',
            ]);

        $this->assertDatabaseHas('access_logs', [
            'badge_id' => $badge->id,
            'user_id' => $user->id,
            'controller_id' => $admin->id,
            'result' => AccessResult::Valid->value,
        ]);
    }

    public function test_active_badge_verification_via_manual_uid_returns_valid_result(): void
    {
        $admin = User::create([
            'name' => 'Admin Controller',
            'email' => 'admin@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Active Student',
            'email' => 'active@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $badge = Badge::create([
            'user_id' => $user->id,
            'badge_uid' => '99999999-8888-7777-6666-555555555555',
            'status' => BadgeStatus::Active,
            'expires_at' => null,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/access/verify', [
            'badge_uid' => '99999999-8888-7777-6666-555555555555',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'result' => 'valid',
            ]);
    }
}
