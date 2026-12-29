<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EpisodeResource;
use App\Http\Resources\PlaylistResource;
use App\Models\Playlist;
use App\Services\ListeningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlaylistController extends Controller
{
    public function __construct(private readonly ListeningService $listeningService) {}

    public function index(Request $request): JsonResponse
    {
        $playlists = $this->listeningService->listPlaylists(
            $request->user(),
            $request->query('category'),
            $request->query('difficulty')
        );

        return response()->json([
            'data' => [
                'categories' => Playlist::CATEGORIES,
                'playlists' => PlaylistResource::collection($playlists),
            ],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $playlist = Playlist::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $details = $this->listeningService->getPlaylistDetails($request->user(), $playlist);

        return response()->json([
            'data' => [
                'playlist' => new PlaylistResource($details['playlist']),
                'next_episode_id' => $details['next_episode_id'],
                'episodes' => $details['episodes']->map(fn (array $row) => [
                    ...(new EpisodeResource($row['episode']))->toArray($request),
                    'is_locked' => $row['is_locked'],
                    'progress' => $row['progress'] ? [
                        'last_position_seconds' => $row['progress']->last_position_seconds,
                        'completion_percentage' => $row['progress']->completion_percentage,
                        'is_completed' => $row['progress']->is_completed,
                        'play_count' => $row['progress']->play_count,
                    ] : null,
                ])->values(),
            ],
        ]);
    }
}
