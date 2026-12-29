<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SentenceExercise;
use App\Services\SentenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SentenceController extends Controller
{
    public function __construct(private readonly SentenceService $sentenceService) {}

    public function index(Request $request): JsonResponse
    {
        $exercises = $this->sentenceService->listExercises($request->query('type'));

        return response()->json([
            'data' => $exercises,
        ]);
    }

    public function submit(Request $request, SentenceExercise $exercise): JsonResponse
    {
        $validated = $request->validate([
            'user_answer' => ['required', 'string', 'max:500'],
        ]);

        $result = $this->sentenceService->submitAttempt(
            $request->user(),
            $exercise,
            $validated['user_answer']
        );

        return response()->json([
            'data' => $result,
        ]);
    }
}
