<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccessLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'badge_id' => $this->badge_id,
            'user_id' => $this->user_id,
            'controller_id' => $this->controller_id,
            'result' => $this->result->value,
            'scanned_at' => $this->scanned_at?->toIso8601String(),
            'user' => new UserResource($this->whenLoaded('user')),
            'controller' => new UserResource($this->whenLoaded('controller')),
            'badge' => new BadgeResource($this->whenLoaded('badge')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
