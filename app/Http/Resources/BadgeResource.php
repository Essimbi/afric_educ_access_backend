<?php

namespace App\Http\Resources;

use App\Services\BadgeService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BadgeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var BadgeService $badgeService */
        $badgeService = app(BadgeService::class);
        $signedToken = $badgeService->generateSignedToken($this->badge_uid);

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'badge_uid' => $this->badge_uid,
            'status' => $this->status->value,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'signed_qr_token' => $signedToken,
            'qr_code_data' => $signedToken,
            'user' => new UserResource($this->whenLoaded('user')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
