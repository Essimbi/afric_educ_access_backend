<?php

namespace App\Services;

use App\Enums\BadgeStatus;
use App\Models\Badge;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BadgeService
{
    private function getSigningKey(): string
    {
        return config('app.qr_signing_key') ?? env('QR_SIGNING_KEY', 'default_secret_key_change_me');
    }

    /**
     * Generate a signed token containing badge_uid and HMAC-SHA256 signature.
     */
    public function generateSignedToken(string $badgeUid): string
    {
        $key = $this->getSigningKey();
        $payload = json_encode(['uid' => $badgeUid]);
        $sig = hash_hmac('sha256', $payload, $key);

        return base64_encode(json_encode([
            'uid' => $badgeUid,
            'sig' => $sig,
        ]));
    }

    /**
     * Verify token signature and extract badge_uid. Returns null if signature is invalid.
     */
    public function verifyTokenSignature(string $token): ?string
    {
        $decodedJson = @base64_decode($token, true);
        if (!$decodedJson) {
            return null;
        }

        $data = @json_decode($decodedJson, true);
        if (!is_array($data) || empty($data['uid']) || empty($data['sig'])) {
            return null;
        }

        $badgeUid = $data['uid'];
        $providedSig = $data['sig'];

        $key = $this->getSigningKey();
        $expectedPayload = json_encode(['uid' => $badgeUid]);
        $expectedSig = hash_hmac('sha256', $expectedPayload, $key);

        if (!hash_equals($expectedSig, $providedSig)) {
            return null;
        }

        return $badgeUid;
    }

    public function createBadge(int $userId, ?string $expiresAt = null): Badge
    {
        $existing = Badge::where('user_id', $userId)->first();
        if ($existing) {
            throw new InvalidArgumentException('Cet utilisateur a déjà un badge numérique.');
        }

        return Badge::create([
            'user_id' => $userId,
            'badge_uid' => (string) Str::uuid(),
            'status' => BadgeStatus::Active,
            'expires_at' => $expiresAt,
        ]);
    }

    public function disableBadge(Badge $badge): Badge
    {
        $badge->update(['status' => BadgeStatus::Disabled]);
        return $badge;
    }

    public function reactivateBadge(Badge $badge): Badge
    {
        if ($badge->status !== BadgeStatus::Disabled) {
            throw new InvalidArgumentException('Seul un badge désactivé peut être réactivé.');
        }

        if ($badge->expires_at && $badge->expires_at->isPast()) {
            throw new InvalidArgumentException('Ce badge est expiré. Utilisez le renouvellement pour lui attribuer un nouveau QR Code.');
        }

        $badge->update(['status' => BadgeStatus::Active]);
        return $badge;
    }

    public function renewBadge(Badge $badge): Badge
    {
        if (!$badge->expires_at || !$badge->expires_at->isPast()) {
            throw new InvalidArgumentException('Seul un badge expiré peut être renouvelé.');
        }

        $validityDays = (int) (config('app.badge_default_validity_days') ?? env('BADGE_DEFAULT_VALIDITY_DAYS', 365));

        $badge->update([
            'badge_uid' => (string) Str::uuid(),
            'status' => BadgeStatus::Active,
            'expires_at' => now()->addDays($validityDays),
        ]);

        return $badge;
    }

    public function getUserBadge(User $user): ?Badge
    {
        return $user->badge;
    }
}
