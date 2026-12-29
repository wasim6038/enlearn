<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Vocabulary;
use App\Services\VocabularyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VocabularyController extends Controller
{
    public function __construct(private readonly VocabularyService $vocabularyService) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->vocabularyService->listVocabulary($request->user(), [
            'search' => $request->query('search'),
            'category' => $request->query('category'),
            'difficulty' => $request->query('difficulty'),
        ]);

        return response()->json([
            'data' => [
                'words' => $paginator->items(),
                'categories' => $this->vocabularyService->getCategories(),
                'stats' => $this->vocabularyService->getStats($request->user()),
            ],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function daily(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->vocabularyService->getDailyWords($request->user()),
        ]);
    }

    public function due(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->vocabularyService->getDueForRevision($request->user()),
        ]);
    }

    public function favorite(Request $request, Vocabulary $vocabulary): JsonResponse
    {
        $uv = $this->vocabularyService->toggleFavorite($request->user(), $vocabulary);

        return response()->json([
            'data' => [
                'vocabulary_id' => $vocabulary->id,
                'is_favorite' => $uv->is_favorite,
            ],
        ]);
    }

    public function review(Request $request, Vocabulary $vocabulary): JsonResponse
    {
        $validated = $request->validate([
            'quality_rating' => ['required', 'integer', 'min:0', 'max:5'],
            'user_sentence' => ['nullable', 'string', 'max:500'],
            'response_time_ms' => ['nullable', 'integer', 'min:0'],
        ]);

        $uv = $this->vocabularyService->submitReview(
            $request->user(),
            $vocabulary,
            (int) $validated['quality_rating'],
            $validated['user_sentence'] ?? null,
            $validated['response_time_ms'] ?? null
        );

        return response()->json([
            'data' => [
                'status' => $uv->status,
                'interval_days' => $uv->interval_days,
                'repetitions' => $uv->repetitions,
                'lapses' => $uv->lapses,
                'ease_factor' => $uv->ease_factor,
                'next_review_at' => $uv->next_review_at?->toIso8601String(),
            ],
            'message' => 'Review recorded.',
        ]);
    }
}
