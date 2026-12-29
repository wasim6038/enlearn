<?php

namespace App\Services;

use App\Models\LearningTask;
use App\Models\ListeningProgress;
use App\Models\SpeakingRecord;
use App\Models\TaskCompletion;
use App\Models\User;
use Carbon\Carbon;

class DashboardService
{
    public function __construct(private readonly UserSetupService $userSetupService) {}

    public function getDashboardData(User $user): array
    {
        $user->loadMissing(['settings', 'streak']);
        $this->userSetupService->ensureTodayTasks($user, $user->settings);

        $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
        $now = Carbon::now($tz);
        $today = $now->toDateString();

        $tasks = LearningTask::where('user_id', $user->id)
            ->whereDate('task_date', $today)
            ->orderBy('id')
            ->get();

        $totalTasks = $tasks->count();
        $completedTasks = $tasks->where('is_completed', true)->count();
        $progressPercentage = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        $streak = $user->streak;
        $upcomingSession = $this->resolveUpcomingSession($user, $now);

        $recentActivities = TaskCompletion::with('task:id,title,task_type')
            ->where('user_id', $user->id)
            ->latest('completed_at')
            ->limit(5)
            ->get()
            ->map(fn (TaskCompletion $item) => [
                'id' => $item->id,
                'title' => $item->task?->title ?? 'Completed task',
                'type' => $item->task?->task_type ?? 'general',
                'completed_at' => $item->completed_at?->toIso8601String(),
            ])
            ->values();

        $weeklyChart = $this->buildWeeklyChart($user, $now);

        return [
            'today_progress' => [
                'percentage' => $progressPercentage,
                'completed_tasks' => $completedTasks,
                'total_tasks' => $totalTasks,
            ],
            'daily_goal' => [
                'listening_minutes' => $user->settings?->daily_listening_minutes ?? 20,
                'vocab_target' => $user->settings?->daily_vocab_target ?? 10,
                'speaking_minutes' => $user->settings?->daily_speaking_minutes ?? 5,
            ],
            'stats' => [
                'current_streak' => $streak?->current_streak ?? 0,
                'longest_streak' => $streak?->longest_streak ?? 0,
                'total_vocabulary_learned' => $streak?->total_words_learned ?? 0,
                'total_listening_minutes' => (int) floor(($streak?->total_listening_seconds ?? 0) / 60),
                'speaking_practice_minutes' => (int) floor(($streak?->total_speaking_seconds ?? 0) / 60),
            ],
            'tasks' => $tasks->map(fn (LearningTask $t) => [
                'id' => $t->id,
                'task_type' => $t->task_type,
                'title' => $t->title,
                'target_count' => $t->target_count,
                'is_completed' => $t->is_completed,
            ])->values(),
            'upcoming_session' => $upcomingSession,
            'recent_activities' => $recentActivities,
            'weekly_chart' => $weeklyChart,
        ];
    }

    private function resolveUpcomingSession(User $user, Carbon $now): array
    {
        $morningTime = $user->settings?->morning_session_time ?? '09:30:00';
        $eveningTime = $user->settings?->evening_session_time ?? '18:40:00';

        $morningAt = Carbon::parse($now->toDateString().' '.$morningTime, $now->timezone);
        $eveningAt = Carbon::parse($now->toDateString().' '.$eveningTime, $now->timezone);

        if ($now->lt($morningAt)) {
            return [
                'slot' => 'morning',
                'title' => 'Morning Commute: Listening & Vocabulary',
                'category' => 'Listening Comprehension',
                'scheduled_time' => $morningAt->format('h:i A'),
                'starts_at_iso' => $morningAt->toIso8601String(),
                'status' => 'upcoming',
            ];
        }

        if ($now->lt($eveningAt)) {
            return [
                'slot' => 'evening',
                'title' => 'Evening Commute: Office & Conversation',
                'category' => 'English for Office',
                'scheduled_time' => $eveningAt->format('h:i A'),
                'starts_at_iso' => $eveningAt->toIso8601String(),
                'status' => 'upcoming',
            ];
        }

        $nextMorning = $morningAt->copy()->addDay();

        return [
            'slot' => 'morning',
            'title' => 'Tomorrow Morning: Listening & Vocabulary',
            'category' => 'Listening Comprehension',
            'scheduled_time' => $nextMorning->format('h:i A'),
            'starts_at_iso' => $nextMorning->toIso8601String(),
            'status' => 'scheduled',
        ];
    }

    private function buildWeeklyChart(User $user, Carbon $now): array
    {
        $start = $now->copy()->subDays(6)->startOfDay();
        $tasks = LearningTask::where('user_id', $user->id)
            ->whereBetween('task_date', [$start->toDateString(), $now->toDateString()])
            ->get()
            ->groupBy(fn (LearningTask $t) => $t->task_date->toDateString());

        $speakingByDate = SpeakingRecord::where('user_id', $user->id)
            ->whereBetween('recorded_at', [$start->copy()->utc(), $now->copy()->endOfDay()->utc()])
            ->get()
            ->groupBy(fn (SpeakingRecord $r) => $r->recorded_at->copy()->timezone($now->timezone)->toDateString());

        $listeningByDate = ListeningProgress::where('user_id', $user->id)
            ->whereBetween('updated_at', [$start->copy()->utc(), $now->copy()->endOfDay()->utc()])
            ->get()
            ->groupBy(fn (ListeningProgress $p) => $p->updated_at->copy()->timezone($now->timezone)->toDateString());

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dateKey = $day->toDateString();
            $dayTasks = $tasks->get($dateKey, collect());
            $completed = $dayTasks->where('is_completed', true)->count();
            $total = $dayTasks->count();

            $speakingSec = $speakingByDate->get($dateKey, collect())->sum('duration_seconds');
            $listeningSec = $listeningByDate->get($dateKey, collect())->sum('listened_seconds_total');
            $minutes = (int) round(($speakingSec + $listeningSec) / 60);

            $days[] = [
                'day' => $day->format('D'),
                'date' => $dateKey,
                'completed' => $completed,
                'total' => $total,
                'minutes' => $minutes,
            ];
        }

        return $days;
    }
}
