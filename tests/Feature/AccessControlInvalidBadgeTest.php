<?php

namespace Tests\Feature;

use App\Enums\AccessResult;
use App\Enums\BadgeStatus;
use App\Enums\UserRole;
use App\Models\Badge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccessControlInvalidBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_badge_verification_returns_badge_disabled_result(): void
    {
        $admin = User::create([
            'name' => 'Admin Controller',
            'email' => 'admin@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Student',
            'email' => 'student@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $badge = Badge::create([
            'user_id' => $user->id,
            'badge_uid' => '11111111-0000-0000-0000-000000000001',
            'status' => BadgeStatus::Disabled,
            'expires_at' => null,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/access/verify', [
            'badge_uid' => '11111111-0000-0000-0000-000000000001',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'result' => 'badge_disabled',
            ]);

        $this->assertDatabaseHas('access_logs', [
            'badge_id' => $badge->id,
            'user_id' => $user->id,
            'result' => AccessResult::BadgeDisabled->value,
        ]);
    }

    public function test_deactivated_user_badge_verification_returns_user_disabled_result(): void
    {
        $admin = User::create([
            'name' => 'Admin Controller',
            'email' => 'admin@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Deactivated Student',
            'email' => 'deactivated@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::User,
            'is_active' => false,
        ]);

        $badge = Badge::create([
            'user_id' => $user->id,
            'badge_uid' => '11111111-0000-0000-0000-000000000003',
            'status' => BadgeStatus::Active,
            'expires_at' => now()->addYear(),
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/access/verify', [
            'badge_uid' => '11111111-0000-0000-0000-000000000003',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'result' => 'user_disabled',
            ]);

        $this->assertDatabaseHas('access_logs', [
            'badge_id' => $badge->id,
            'user_id' => $user->id,
            'result' => AccessResult::UserDisabled->value,
        ]);
    }

    public function test_expired_badge_verification_returns_expired_result(): void
    {
        $admin = User::create([
            'name' => 'Admin Controller',
            'email' => 'admin@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Student',
            'email' => 'student2@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $badge = Badge::create([
            'user_id' => $user->id,
            'badge_uid' => '11111111-0000-0000-0000-000000000002',
            'status' => BadgeStatus::Active,
            'expires_at' => now()->subDay(),
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/access/verify', [
            'badge_uid' => '11111111-0000-0000-0000-000000000002',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'result' => 'expired',
            ]);

        $this->assertDatabaseHas('access_logs', [
            'badge_id' => $badge->id,
            'user_id' => $user->id,
            'result' => AccessResult::Expired->value,
        ]);
    }

    public function test_unknown_badge_verification_returns_unknown_result(): void
    {
        $admin = User::create([
            'name' => 'Admin Controller',
            'email' => 'admin@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/access/verify', [
            'badge_uid' => '00000000-0000-0000-0000-000000000000',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'result' => 'unknown',
            ]);

        $this->assertDatabaseHas('access_logs', [
            'badge_id' => null,
            'user_id' => null,
            'result' => AccessResult::Unknown->value,
        ]);
    }

    public function test_invalid_signature_qr_token_returns_invalid_result(): void
    {
        $admin = User::create([
            'name' => 'Admin Controller',
            'email' => 'admin@africeduc.org',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        Sanctum::actingAs($admin);

        $invalidToken = base64_encode(json_encode([
            'uid' => 'fake-uuid',
            'sig' => 'fake-signature',
        ]));

        $response = $this->postJson('/api/access/verify', [
            'token' => $invalidToken,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'result' => 'invalid',
            ]);

        $this->assertDatabaseHas('access_logs', [
            'badge_id' => null,
            'user_id' => null,
            'result' => AccessResult::Invalid->value,
        ]);
    }
}
