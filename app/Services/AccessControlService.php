<?php

namespace App\Services;

use App\Enums\AccessResult;
use App\Enums\BadgeStatus;
use App\Models\AccessLog;
use App\Models\Badge;
use App\Models\User;
use Illuminate\Support\Carbon;

class AccessControlService
{
    public function __construct(
        protected BadgeService $badgeService
    ) {}

    public function verifyAndLog(?string $token, ?string $badgeUid, ?User $controller): array
    {
        $now = Carbon::now();
        $targetBadgeUid = null;
        $invalidSignature = false;

        if ($token) {
            $targetBadgeUid = $this->badgeService->verifyTokenSignature($token);
            if (!$targetBadgeUid) {
                $invalidSignature = true;
            }
        } else {
            $targetBadgeUid = $badgeUid;
        }

        if ($invalidSignature || !$targetBadgeUid) {
            $log = AccessLog::create([
                'badge_id' => null,
                'user_id' => null,
                'controller_id' => $controller?->id,
                'result' => AccessResult::Invalid,
                'scanned_at' => $now,
            ]);

            return [
                'result' => AccessResult::Invalid->value,
                'message' => 'Token ou signature de QR Code invalide.',
                'log' => $log,
            ];
        }

        $badge = Badge::with('user')->where('badge_uid', $targetBadgeUid)->first();

        if (!$badge) {
            $log = AccessLog::create([
                'badge_id' => null,
                'user_id' => null,
                'controller_id' => $controller?->id,
                'result' => AccessResult::Unknown,
                'scanned_at' => $now,
            ]);

            return [
                'result' => AccessResult::Unknown->value,
                'message' => 'Badge inconnu ou non enregistré dans le système.',
                'log' => $log,
            ];
        }

        $user = $badge->user;

        // Check user active status
        if (!$user || !$user->is_active) {
            $log = AccessLog::create([
                'badge_id' => $badge->id,
                'user_id' => $user?->id,
                'controller_id' => $controller?->id,
                'result' => AccessResult::Disabled,
                'scanned_at' => $now,
            ]);

            return [
                'result' => AccessResult::Disabled->value,
                'message' => 'Accès refusé : Le compte de cet utilisateur est désactivé.',
                'user' => $user,
                'badge' => $badge,
                'log' => $log,
            ];
        }

        // Check badge status
        if ($badge->status === BadgeStatus::Disabled) {
            $log = AccessLog::create([
                'badge_id' => $badge->id,
                'user_id' => $user->id,
                'controller_id' => $controller?->id,
                'result' => AccessResult::Disabled,
                'scanned_at' => $now,
            ]);

            return [
                'result' => AccessResult::Disabled->value,
                'message' => 'Accès refusé : Ce badge est désactivé.',
                'user' => $user,
                'badge' => $badge,
                'log' => $log,
            ];
        }

        if ($badge->status === BadgeStatus::Expired || ($badge->expires_at && $badge->expires_at->isPast())) {
            if ($badge->status !== BadgeStatus::Expired) {
                $badge->update(['status' => BadgeStatus::Expired]);
            }

            $log = AccessLog::create([
                'badge_id' => $badge->id,
                'user_id' => $user->id,
                'controller_id' => $controller?->id,
                'result' => AccessResult::Expired,
                'scanned_at' => $now,
            ]);

            return [
                'result' => AccessResult::Expired->value,
                'message' => 'Accès refusé : Ce badge est expiré.',
                'user' => $user,
                'badge' => $badge,
                'log' => $log,
            ];
        }

        // Valid access
        $log = AccessLog::create([
            'badge_id' => $badge->id,
            'user_id' => $user->id,
            'controller_id' => $controller?->id,
            'result' => AccessResult::Valid,
            'scanned_at' => $now,
        ]);

        return [
            'result' => AccessResult::Valid->value,
            'message' => 'Accès autorisé.',
            'user' => $user,
            'badge' => $badge,
            'log' => $log,
        ];
    }
}
