<?php

namespace App\Services;

use App\Models\LearningEvaluation;
use App\Models\LearningStreak;
use App\Models\LearningTask;
use App\Models\SentenceAttempt;
use App\Models\SpeakingRecord;
use App\Models\User;
use App\Models\UserVocabulary;
use Carbon\Carbon;

class AnalyticsService
{
    public function getWeeklyAnalytics(User $user): array
    {
        $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
        $now = Carbon::now($tz);

        return $this->buildRangeAnalytics($user, $now->copy()->subDays(6)->startOfDay(), $now, 'weekly');
    }

    public function getMonthlyAnalytics(User $user): array
    {
        $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
        $now = Carbon::now($tz);

        return $this->buildRangeAnalytics($user, $now->copy()->subDays(29)->startOfDay(), $now, 'monthly');
    }

    public function saveEvaluation(User $user, array $data): LearningEvaluation
    {
        $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
        $now = Carbon::now($tz);
        $periodStart = $data['period_type'] === 'weekly'
            ? $now->copy()->startOfWeek()->toDateString()
            : $now->copy()->startOfMonth()->toDateString();

        return LearningEvaluation::updateOrCreate(
            [
                'user_id' => $user->id,
                'period_type' => $data['period_type'],
                'period_start' => $periodStart,
            ],
            [
                'confidence_rating' => $data['confidence_rating'],
                'fluency_rating' => $data['fluency_rating'],
                'biggest_win' => $data['biggest_win'] ?? null,
                'focus_next_period' => $data['focus_next_period'] ?? null,
            ]
        );
    }

    private function buildRangeAnalytics(User $user, Carbon $start, Carbon $end, string $periodType): array
    {
        $streak = LearningStreak::firstWhere('user_id', $user->id);

        $tasks = LearningTask::where('user_id', $user->id)
            ->whereBetween('task_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $totalTasks = $tasks->count();
        $completedTasks = $tasks->where('is_completed', true)->count();
        $taskCompletionPct = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        $vocabEntries = UserVocabulary::where('user_id', $user->id)->get();
        $totalVocab = $vocabEntries->count();
        $retainedVocab = $vocabEntries->where('lapses', 0)->where('repetitions', '>', 0)->count();
        $vocabRetentionPct = $totalVocab > 0 ? (int) round(($retainedVocab / $totalVocab) * 100) : 0;

        $sentenceAttempts = SentenceAttempt::where('user_id', $user->id)
            ->whereBetween('attempted_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->count();

        $speakingSeconds = SpeakingRecord::where('user_id', $user->id)
            ->whereBetween('recorded_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->sum('duration_seconds');

        $dailySeries = [];
        $days = (int) $start->diffInDays($end->copy()->startOfDay()) + 1;
        $tasksByDate = $tasks->groupBy(fn (LearningTask $t) => $t->task_date->toDateString());

        for ($i = 0; $i < $days; $i++) {
            $d = $start->copy()->addDays($i);
            $key = $d->toDateString();
            $dayTasks = $tasksByDate->get($key, collect());
            $done = $dayTasks->where('is_completed', true)->count();

            $dailySeries[] = [
                'label' => $periodType === 'weekly' ? $d->format('D') : $d->format('d M'),
                'date' => $key,
                'completed_tasks' => $done,
                'total_tasks' => $dayTasks->count(),
            ];
        }

        $evaluations = LearningEvaluation::where('user_id', $user->id)
            ->latest('period_start')
            ->limit(6)
            ->get();

        return [
            'summary' => [
                'total_listening_hours' => round(($streak?->total_listening_seconds ?? 0) / 3600, 1),
                'total_vocabulary_learned' => $streak?->total_words_learned ?? 0,
                'vocabulary_retention_pct' => $vocabRetentionPct,
                'speaking_practice_minutes' => (int) floor($speakingSeconds / 60),
                'completed_exercises' => $sentenceAttempts + $completedTasks,
                'task_completion_pct' => $taskCompletionPct,
                'current_streak' => $streak?->current_streak ?? 0,
            ],
            'series' => $dailySeries,
            'evaluations' => $evaluations,
        ];
    }
}
