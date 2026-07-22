<?php

namespace App\Http\Controllers;

use App\Http\Requests\VerifyBadgeRequest;
use App\Http\Resources\AccessLogResource;
use App\Http\Resources\BadgeResource;
use App\Http\Resources\UserResource;
use App\Services\AccessControlService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AccessControlController extends Controller
{
    public function __construct(
        protected AccessControlService $accessControlService
    ) {}

    public function verify(VerifyBadgeRequest $request): JsonResponse
    {
        $result = $this->accessControlService->verifyAndLog(
            $request->validated('token'),
            $request->validated('badge_uid'),
            $request->user()
        );

        $httpStatus = ($result['result'] === 'valid')
            ? Response::HTTP_OK
            : Response::HTTP_UNPROCESSABLE_ENTITY;

        $response = [
            'result' => $result['result'],
            'message' => $result['message'],
            'log' => new AccessLogResource($result['log']),
        ];

        if (isset($result['user'])) {
            $response['user'] = new UserResource($result['user']);
        }

        if (isset($result['badge'])) {
            $response['badge'] = new BadgeResource($result['badge']);
        }

        return response()->json($response, $httpStatus);
    }
}
