<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Listening\SaveProgressRequest;
use App\Http\Resources\EpisodeResource;
use App\Models\ListeningProgress;
use App\Models\PlaylistEpisode;
use App\Services\ListeningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListeningController extends Controller
{
    public function __construct(private readonly ListeningService $listeningService) {}

    public function showEpisode(Request $request, PlaylistEpisode $episode): JsonResponse
    {
        abort_unless($episode->is_active, 404);

        $details = $this->listeningService->getEpisodeWithNeighbors($request->user(), $episode);

        return response()->json([
            'data' => [
                'episode' => new EpisodeResource($details['episode']),
                'previous_episode_id' => $details['previous_episode_id'],
                'next_episode_id' => $details['next_episode_id'],
                'progress' => $details['progress'] ? [
                    'last_position_seconds' => $details['progress']->last_position_seconds,
                    'completion_percentage' => $details['progress']->completion_percentage,
                    'is_completed' => $details['progress']->is_completed,
                    'play_count' => $details['progress']->play_count,
                ] : null,
            ],
        ]);
    }

    public function saveProgress(SaveProgressRequest $request, PlaylistEpisode $episode): JsonResponse
    {
        abort_unless($episode->is_active, 404);

        $progress = $this->listeningService->saveProgress(
            $request->user(),
            $episode,
            $request->validated()
        );

        return response()->json([
            'data' => [
                'last_position_seconds' => $progress->last_position_seconds,
                'listened_seconds_total' => $progress->listened_seconds_total,
                'completion_percentage' => $progress->completion_percentage,
                'is_completed' => $progress->is_completed,
                'play_count' => $progress->play_count,
            ],
            'message' => 'Listening progress saved.',
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $paginator = $this->listeningService->getHistory($request->user());

        return response()->json([
            'data' => collect($paginator->items())->map(fn (ListeningProgress $item) => [
                'id' => $item->id,
                'episode_id' => $item->episode_id,
                'episode_title' => $item->episode?->title,
                'playlist_title' => $item->playlist?->title,
                'playlist_slug' => $item->playlist?->slug,
                'category' => $item->playlist?->category,
                'completion_percentage' => $item->completion_percentage,
                'is_completed' => $item->is_completed,
                'listened_seconds_total' => $item->listened_seconds_total,
                'updated_at' => $item->updated_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
