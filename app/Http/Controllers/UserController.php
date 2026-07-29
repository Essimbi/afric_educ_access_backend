<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $perPage = (int) $request->query('per_page', 15);
        $users = $this->userService->listUsers($perPage);

        return response()->json([
            'data' => UserResource::collection($users),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ], Response::HTTP_OK);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $user = $this->userService->createUser($request->validated());

        return response()->json([
            'message' => 'Utilisateur créé avec succès.',
            'user' => new UserResource($user),
        ], Response::HTTP_CREATED);
    }

    public function activate(User $user): JsonResponse
    {
        $this->authorize('updateStatus', User::class);

        $user = $this->userService->activateUser($user);

        return response()->json([
            'message' => 'Utilisateur activé avec succès.',
            'user' => new UserResource($user),
        ], Response::HTTP_OK);
    }

    public function deactivate(User $user): JsonResponse
    {
        $this->authorize('updateStatus', User::class);

        $user = $this->userService->deactivateUser($user);

        return response()->json([
            'message' => 'Utilisateur désactivé avec succès.',
            'user' => new UserResource($user),
        ], Response::HTTP_OK);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load('badge');

        return response()->json([
            'user' => new UserResource($user),
        ], Response::HTTP_OK);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->userService->updateProfile($request->user(), $request->validated());

        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'user' => new UserResource($user->load('badge')),
        ], Response::HTTP_OK);
    }
}
