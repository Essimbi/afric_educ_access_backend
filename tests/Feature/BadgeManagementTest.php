<?php

namespace Tests\Feature;

use App\Enums\BadgeStatus;
use App\Enums\UserRole;
use App\Models\Badge;
use App\Models\User;
use App\Services\BadgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class BadgeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $user;
    protected BadgeService $badgeService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->badgeService = app(BadgeService::class);

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_reactivate_disabled_non_expired_badge(): void
    {
        $badge = Badge::create([
            'user_id' => $this->user->id,
            'badge_uid' => (string) Str::uuid(),
            'status' => BadgeStatus::Disabled,
            'expires_at' => Carbon::now()->addDays(30),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/badges/{$badge->id}/reactivate");

        $response->assertStatus(200)
            ->assertJsonPath('badge.status', 'active');

        $this->assertEquals(BadgeStatus::Active, $badge->fresh()->status);
    }

    public function test_cannot_reactivate_expired_disabled_badge(): void
    {
        $badge = Badge::create([
            'user_id' => $this->user->id,
            'badge_uid' => (string) Str::uuid(),
            'status' => BadgeStatus::Disabled,
            'expires_at' => Carbon::now()->subDays(5),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/badges/{$badge->id}/reactivate");

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ce badge est expiré. Utilisez le renouvellement pour lui attribuer un nouveau QR Code.');

        $this->assertEquals(BadgeStatus::Disabled, $badge->fresh()->status);
    }

    public function test_admin_can_renew_expired_badge_and_old_token_is_invalidated(): void
    {
        $oldBadgeUid = '11111111-1111-4111-8111-111111111111';
        $badge = Badge::create([
            'user_id' => $this->user->id,
            'badge_uid' => $oldBadgeUid,
            'status' => BadgeStatus::Expired,
            'expires_at' => Carbon::now()->subMonth(),
        ]);

        $oldToken = $this->badgeService->generateSignedToken($oldBadgeUid);

        // Sign token with old badge_uid and verify it worked initially for signature
        $this->assertEquals($oldBadgeUid, $this->badgeService->verifyTokenSignature($oldToken));

        // Renew badge
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/badges/{$badge->id}/renew");

        $response->assertStatus(200)
            ->assertJsonPath('badge.status', 'active');

        $freshBadge = $badge->fresh();
        $this->assertNotEquals($oldBadgeUid, $freshBadge->badge_uid);
        $this->assertEquals(BadgeStatus::Active, $freshBadge->status);
        $this->assertTrue($freshBadge->expires_at->isFuture());

        // Verifying scan with old token now fails (returns unknown because badge_uid no longer exists)
        $accessControlService = app(\App\Services\AccessControlService::class);
        $result = $accessControlService->verifyAndLog($oldToken, null, $this->admin);

        $this->assertEquals('unknown', $result['result']);
        $this->assertStringContainsString('inconnu', strtolower($result['message']));
    }

    public function test_cannot_renew_active_non_expired_badge(): void
    {
        $badge = Badge::create([
            'user_id' => $this->user->id,
            'badge_uid' => (string) Str::uuid(),
            'status' => BadgeStatus::Active,
            'expires_at' => Carbon::now()->addDays(30),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/badges/{$badge->id}/renew");

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Seul un badge expiré peut être renouvelé.');
    }
}
