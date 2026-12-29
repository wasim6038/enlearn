<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function __construct(private readonly SyncService $syncService) {}

    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mutations' => ['required', 'array', 'max:100'],
            'mutations.*.type' => ['required', 'in:listening_progress,task_complete,vocab_review'],
            'mutations.*.payload' => ['required', 'array'],
        ]);

        $result = $this->syncService->processBatch($request->user(), $validated['mutations']);

        return response()->json([
            'data' => $result,
            'message' => 'Offline changes synchronized.',
        ]);
    }
}
