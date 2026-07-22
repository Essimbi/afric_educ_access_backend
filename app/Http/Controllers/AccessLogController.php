<?php

namespace App\Http\Controllers;

use App\Http\Resources\AccessLogResource;
use App\Models\AccessLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AccessLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AccessLog::class);

        $query = AccessLog::with(['user', 'badge', 'controller'])->latest('scanned_at');

        if ($request->filled('result')) {
            $query->where('result', $request->query('result'));
        }

        if ($request->filled('date')) {
            $query->whereDate('scanned_at', $request->query('date'));
        }

        $perPage = (int) $request->query('per_page', 15);
        $logs = $query->paginate($perPage);

        return response()->json([
            'data' => AccessLogResource::collection($logs),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ], Response::HTTP_OK);
    }

    public function myLogs(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 15);
        $logs = AccessLog::with(['badge', 'controller'])
            ->where('user_id', $request->user()->id)
            ->latest('scanned_at')
            ->paginate($perPage);

        return response()->json([
            'data' => AccessLogResource::collection($logs),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ], Response::HTTP_OK);
    }
}
