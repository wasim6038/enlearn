<?php

namespace App\Services;

use App\Models\LearningSchedule;
use App\Models\LearningSession;
use App\Models\ListeningProgress;
use App\Models\Playlist;
use App\Models\PlaylistEpisode;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ScheduleEngineService
{
    public function ensureDefaultSchedules(User $user): Collection
    {
        $user->loadMissing('settings');

        $morningTime = $user->settings?->morning_session_time ?? '09:30:00';
        $eveningTime = $user->settings?->evening_session_time ?? '18:40:00';
        $duration = $user->settings?->daily_listening_minutes ?? 20;

        $morningPlaylist = Playlist::where('category', 'Listening Comprehension')
            ->where('is_active', true)
            ->first() ?? Playlist::where('is_active', true)->first();

        $eveningPlaylist = Playlist::where('category', 'English for Office')
            ->where('is_active', true)
            ->first() ?? Playlist::where('is_active', true)->skip(1)->first() ?? $morningPlaylist;

        LearningSchedule::firstOrCreate(
            ['user_id' => $user->id, 'slot_type' => 'morning'],
            [
                'title' => 'Morning Commute: Listening & Vocabulary',
                'start_time' => $morningTime,
                'learning_category' => 'Listening Comprehension',
                'preferred_playlist_id' => $morningPlaylist?->id,
                'target_duration_minutes' => $duration,
                'is_active' => true,
            ]
        );

        LearningSchedule::firstOrCreate(
            ['user_id' => $user->id, 'slot_type' => 'evening'],
            [
                'title' => 'Evening Commute: Office & Conversation',
                'start_time' => $eveningTime,
                'learning_category' => 'English for Office',
                'preferred_playlist_id' => $eveningPlaylist?->id,
                'target_duration_minutes' => $duration,
                'is_active' => true,
            ]
        );

        return LearningSchedule::with('preferredPlaylist:id,title,slug,category')
            ->where('user_id', $user->id)
            ->orderBy('start_time')
            ->get();
    }

    public function getTodaySessions(User $user): Collection
    {
        return DB::transaction(function () use ($user) {
            $schedules = $this->ensureDefaultSchedules($user);
            $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
            $now = Carbon::now($tz);
            $today = $now->toDateString();

            // Mark past pending sessions from earlier days as missed
            LearningSession::where('user_id', $user->id)
                ->whereDate('session_date', '<', $today)
                ->where('status', 'pending')
                ->update(['status' => 'missed']);

            $completedEpisodeIds = ListeningProgress::where('user_id', $user->id)
                ->where('is_completed', true)
                ->pluck('episode_id');

            foreach ($schedules as $schedule) {
                if (! $schedule->is_active) {
                    continue;
                }

                $existing = LearningSession::where('user_id', $user->id)
                    ->whereDate('session_date', $today)
                    ->where('slot_type', $schedule->slot_type)
                    ->first();

                if ($existing) {
                    continue;
                }

                [$playlistId, $episodeId] = $this->resolveNextContent($schedule, $completedEpisodeIds);

                $scheduledAt = Carbon::parse("{$today} {$schedule->start_time}", $tz)->utc();

                LearningSession::create([
                    'user_id' => $user->id,
                    'schedule_id' => $schedule->id,
                    'session_date' => $today,
                    'slot_type' => $schedule->slot_type,
                    'title' => $schedule->title,
                    'assigned_playlist_id' => $playlistId,
                    'assigned_episode_id' => $episodeId,
                    'status' => 'pending',
                    'scheduled_at' => $scheduledAt,
                ]);
            }

            return LearningSession::with([
                'assignedPlaylist:id,title,slug,category',
                'assignedEpisode:id,playlist_id,sequence_number,title,duration_seconds',
            ])
                ->where('user_id', $user->id)
                ->whereDate('session_date', $today)
                ->orderBy('scheduled_at')
                ->get();
        });
    }

    public function rescheduleSession(LearningSession $session, string $newTime, ?string $newDate = null): LearningSession
    {
        $tz = $session->user?->settings?->timezone ?? 'Asia/Kolkata';
        $date = $newDate ?? $session->session_date->toDateString();
        $scheduledAt = Carbon::parse("{$date} {$newTime}", $tz)->utc();

        $session->update([
            'session_date' => $date,
            'scheduled_at' => $scheduledAt,
            'status' => 'rescheduled',
        ]);

        return $session->fresh(['assignedPlaylist', 'assignedEpisode']);
    }

    public function completeSession(LearningSession $session): LearningSession
    {
        $session->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return $session->fresh(['assignedPlaylist', 'assignedEpisode']);
    }

    private function resolveNextContent(LearningSchedule $schedule, Collection $completedEpisodeIds): array
    {
        $playlist = $schedule->preferredPlaylist
            ?? Playlist::where('category', $schedule->learning_category)->where('is_active', true)->first()
            ?? Playlist::where('is_active', true)->first();

        if (! $playlist) {
            return [null, null];
        }

        $nextEpisode = PlaylistEpisode::where('playlist_id', $playlist->id)
            ->where('is_active', true)
            ->whereNotIn('id', $completedEpisodeIds)
            ->orderBy('sequence_number')
            ->first()
            ?? PlaylistEpisode::where('playlist_id', $playlist->id)
                ->where('is_active', true)
                ->orderBy('sequence_number')
                ->first();

        return [$playlist->id, $nextEpisode?->id];
    }
}
