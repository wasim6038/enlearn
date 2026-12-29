<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LearningTask;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $taskService) {}

    public function today(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->taskService->getTodayTasks($request->user()),
        ]);
    }

    public function complete(Request $request, LearningTask $task): JsonResponse
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->taskService->completeTask(
            $request->user(),
            $task,
            $validated['notes'] ?? null
        );

        return response()->json([
            'data' => $updated,
            'message' => 'Task marked as completed.',
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->taskService->getHistory($request->user()),
        ]);
    }
}
