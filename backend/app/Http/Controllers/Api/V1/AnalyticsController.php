<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __construct(private readonly AnalyticsService $analyticsService) {}

    public function weekly(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->analyticsService->getWeeklyAnalytics($request->user()),
        ]);
    }

    public function monthly(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->analyticsService->getMonthlyAnalytics($request->user()),
        ]);
    }

    public function storeEvaluation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period_type' => ['required', 'in:weekly,monthly'],
            'confidence_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'fluency_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'biggest_win' => ['nullable', 'string', 'max:1000'],
            'focus_next_period' => ['nullable', 'string', 'max:1000'],
        ]);

        $evaluation = $this->analyticsService->saveEvaluation($request->user(), $validated);

        return response()->json([
            'data' => $evaluation,
            'message' => 'Self-evaluation saved.',
        ], 201);
    }
}
