<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBadgeRequest;
use App\Http\Resources\BadgeResource;
use App\Models\Badge;
use App\Services\BadgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BadgeController extends Controller
{
    public function __construct(
        protected BadgeService $badgeService
    ) {}

    public function store(StoreBadgeRequest $request): JsonResponse
    {
        $this->authorize('create', Badge::class);

        $badge = $this->badgeService->createBadge(
            $request->validated('user_id'),
            $request->validated('expires_at')
        );

        return response()->json([
            'message' => 'Badge numérique généré avec succès.',
            'badge' => new BadgeResource($badge->load('user')),
        ], Response::HTTP_CREATED);
    }

    public function show(Badge $badge): JsonResponse
    {
        $this->authorize('view', $badge);

        return response()->json([
            'badge' => new BadgeResource($badge->load('user')),
        ], Response::HTTP_OK);
    }

    public function disable(Badge $badge): JsonResponse
    {
        $this->authorize('disable', $badge);

        $badge = $this->badgeService->disableBadge($badge);

        return response()->json([
            'message' => 'Badge désactivé avec succès.',
            'badge' => new BadgeResource($badge->load('user')),
        ], Response::HTTP_OK);
    }

    public function reactivate(Badge $badge): JsonResponse
    {
        $this->authorize('reactivate', $badge);

        try {
            $badge = $this->badgeService->reactivateBadge($badge);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Badge réactivé avec succès.',
            'badge' => new BadgeResource($badge->load('user')),
        ], Response::HTTP_OK);
    }

    public function renew(Badge $badge): JsonResponse
    {
        $this->authorize('renew', $badge);

        try {
            $badge = $this->badgeService->renewBadge($badge);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Badge renouvelé avec succès (nouveau QR Code généré).',
            'badge' => new BadgeResource($badge->load('user')),
        ], Response::HTTP_OK);
    }

    public function myBadge(Request $request): JsonResponse
    {
        $badge = $this->badgeService->getUserBadge($request->user());

        if (!$badge) {
            return response()->json([
                'message' => 'Aucun badge attribué à cet utilisateur.'
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'badge' => new BadgeResource($badge->load('user')),
        ], Response::HTTP_OK);
    }
}
