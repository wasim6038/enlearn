<?php

namespace App\Services;

use App\Models\LearningStreak;
use App\Models\LearningTask;
use App\Models\ListeningProgress;
use App\Models\Playlist;
use App\Models\PlaylistEpisode;
use App\Models\TaskCompletion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListeningService
{
    public function listPlaylists(User $user, ?string $category = null, ?string $difficulty = null): Collection
    {
        $query = Playlist::query()
            ->where('is_active', true)
            ->with(['episodes' => fn ($q) => $q->where('is_active', true)->orderBy('sequence_number')])
            ->orderBy('sort_order');

        if ($category) {
            $query->where('category', $category);
        }

        if ($difficulty) {
            $query->where('difficulty_level', $difficulty);
        }

        $playlists = $query->get();

        $progressByEpisode = ListeningProgress::where('user_id', $user->id)
            ->get()
            ->keyBy('episode_id');

        return $playlists->map(function (Playlist $playlist) use ($progressByEpisode) {
            $episodes = $playlist->episodes;
            $completedCount = $episodes->filter(
                fn (PlaylistEpisode $ep) => $progressByEpisode->get($ep->id)?->is_completed === true
            )->count();

            $nextEpisode = $episodes->first(
                fn (PlaylistEpisode $ep) => ($progressByEpisode->get($ep->id)?->is_completed ?? false) === false
            ) ?? $episodes->first();

            $playlist->setAttribute('episodes_count', $episodes->count());
            $playlist->setAttribute('completed_episodes_count', $completedCount);
            $playlist->setAttribute('next_episode_id', $nextEpisode?->id);

            return $playlist;
        });
    }

    public function getPlaylistDetails(User $user, Playlist $playlist): array
    {
        $episodes = $playlist->episodes()
            ->where('is_active', true)
            ->orderBy('sequence_number')
            ->get();

        $progressMap = ListeningProgress::where('user_id', $user->id)
            ->where('playlist_id', $playlist->id)
            ->get()
            ->keyBy('episode_id');

        $previousCompleted = true;
        $nextEpisodeId = null;

        $mappedEpisodes = $episodes->map(function (PlaylistEpisode $ep) use ($progressMap, &$previousCompleted, &$nextEpisodeId) {
            $progress = $progressMap->get($ep->id);
            $isCompleted = $progress?->is_completed ?? false;
            $isLocked = ! $previousCompleted && ! $isCompleted;

            if (! $isCompleted && $nextEpisodeId === null) {
                $nextEpisodeId = $ep->id;
            }

            $previousCompleted = $isCompleted;

            return [
                'episode' => $ep,
                'progress' => $progress,
                'is_locked' => $isLocked,
            ];
        });

        return [
            'playlist' => $playlist,
            'next_episode_id' => $nextEpisodeId ?? $episodes->first()?->id,
            'episodes' => $mappedEpisodes,
        ];
    }

    public function getEpisodeWithNeighbors(User $user, PlaylistEpisode $episode): array
    {
        $episode->loadMissing('playlist');
        $progress = ListeningProgress::where('user_id', $user->id)
            ->where('episode_id', $episode->id)
            ->first();

        $siblings = PlaylistEpisode::where('playlist_id', $episode->playlist_id)
            ->where('is_active', true)
            ->orderBy('sequence_number')
            ->pluck('id')
            ->values();

        $idx = $siblings->search($episode->id);
        $prevId = ($idx !== false && $idx > 0) ? $siblings[$idx - 1] : null;
        $nextId = ($idx !== false && $idx < $siblings->count() - 1) ? $siblings[$idx + 1] : null;

        return [
            'episode' => $episode,
            'progress' => $progress,
            'previous_episode_id' => $prevId,
            'next_episode_id' => $nextId,
        ];
    }

    public function saveProgress(User $user, PlaylistEpisode $episode, array $payload): ListeningProgress
    {
        return DB::transaction(function () use ($user, $episode, $payload) {
            $progress = ListeningProgress::firstOrNew([
                'user_id' => $user->id,
                'episode_id' => $episode->id,
            ]);

            $isNew = ! $progress->exists;
            $progress->playlist_id = $episode->playlist_id;

            $position = (int) $payload['last_position_seconds'];
            $delta = (int) ($payload['delta_seconds'] ?? 0);
            $duration = max(1, $episode->duration_seconds);
            $percentage = min(100, (int) round(($position / $duration) * 100));
            $markedCompleted = (bool) ($payload['is_completed'] ?? false) || $percentage >= 90;

            $progress->last_position_seconds = $markedCompleted ? 0 : $position;
            $progress->listened_seconds_total = (int) $progress->listened_seconds_total + max(0, $delta);
            $progress->completion_percentage = $progress->is_completed ? 100 : max((int) $progress->completion_percentage, $percentage);

            if ($isNew || ($payload['started_new_play'] ?? false)) {
                $progress->play_count = (int) $progress->play_count + 1;
            }

            if ($markedCompleted && ! $progress->is_completed) {
                $progress->is_completed = true;
                $progress->completion_percentage = 100;
                $progress->completed_at = now();
            }

            if (! empty($payload['client_updated_at'])) {
                $progress->client_updated_at = Carbon::parse($payload['client_updated_at']);
            }

            $progress->save();

            if ($delta > 0 || $markedCompleted) {
                $this->recordListeningActivity($user, $delta);
            }

            return $progress->fresh();
        });
    }

    public function getHistory(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return ListeningProgress::with(['episode:id,playlist_id,sequence_number,title,duration_seconds', 'playlist:id,title,slug,category'])
            ->where('user_id', $user->id)
            ->orderByDesc('updated_at')
            ->paginate($perPage);
    }

    private function recordListeningActivity(User $user, int $deltaSeconds): void
    {
        $user->loadMissing('settings');
        $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
        $today = Carbon::now($tz)->toDateString();

        $streak = LearningStreak::firstOrCreate(
            ['user_id' => $user->id],
            [
                'current_streak' => 0,
                'longest_streak' => 0,
                'total_listening_seconds' => 0,
                'total_speaking_seconds' => 0,
                'total_words_learned' => 0,
            ]
        );

        $streak->total_listening_seconds += max(0, $deltaSeconds);

        $lastDate = $streak->last_activity_date?->toDateString();
        if ($lastDate !== $today) {
            $yesterday = Carbon::now($tz)->subDay()->toDateString();
            $streak->current_streak = ($lastDate === $yesterday) ? $streak->current_streak + 1 : 1;
            $streak->longest_streak = max($streak->longest_streak, $streak->current_streak);
            $streak->last_activity_date = $today;
        }

        $streak->save();

        // Check if today's listening task goal is reached
        $listeningTask = LearningTask::where('user_id', $user->id)
            ->whereDate('task_date', $today)
            ->where('task_type', 'listening')
            ->where('is_completed', false)
            ->first();

        if ($listeningTask) {
            $todaySeconds = ListeningProgress::where('user_id', $user->id)
                ->whereDate('updated_at', $today)
                ->sum('listened_seconds_total');

            if ($todaySeconds >= ($listeningTask->target_count * 60) || $deltaSeconds >= 10) {
                $listeningTask->update(['is_completed' => true]);
                TaskCompletion::create([
                    'user_id' => $user->id,
                    'learning_task_id' => $listeningTask->id,
                    'progress_count' => $listeningTask->target_count,
                    'completed_at' => now(),
                ]);
            }
        }
    }
}
