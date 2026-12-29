<?php

namespace App\Services;

use App\Models\LearningStreak;
use App\Models\LearningTask;
use App\Models\TaskCompletion;
use App\Models\User;
use App\Models\UserVocabulary;
use App\Models\Vocabulary;
use App\Models\VocabularyReview;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VocabularyService
{
    public function listVocabulary(User $user, array $filters): LengthAwarePaginator
    {
        $query = Vocabulary::query()->where('is_active', true);

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($term) {
                $q->where('word', 'like', $term)
                    ->orWhere('hindi_meaning', 'like', $term)
                    ->orWhere('example_sentence', 'like', $term);
            });
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['difficulty'])) {
            $query->where('difficulty_level', $filters['difficulty']);
        }

        $paginator = $query->orderBy('word')->paginate(20);
        $userMap = UserVocabulary::where('user_id', $user->id)
            ->whereIn('vocabulary_id', collect($paginator->items())->pluck('id'))
            ->get()
            ->keyBy('vocabulary_id');

        $paginator->getCollection()->transform(function (Vocabulary $vocab) use ($userMap) {
            $uv = $userMap->get($vocab->id);
            $vocab->setAttribute('user_state', $uv ? [
                'status' => $uv->status,
                'is_favorite' => $uv->is_favorite,
                'lapses' => $uv->lapses,
                'next_review_at' => $uv->next_review_at?->toIso8601String(),
            ] : [
                'status' => 'new',
                'is_favorite' => false,
                'lapses' => 0,
                'next_review_at' => null,
            ]);

            return $vocab;
        });

        return $paginator;
    }

    public function getDailyWords(User $user): array
    {
        $user->loadMissing('settings');
        $target = $user->settings?->daily_vocab_target ?? 10;

        $learnedIds = UserVocabulary::where('user_id', $user->id)
            ->whereIn('status', ['learned', 'mastered'])
            ->pluck('vocabulary_id');

        $words = Vocabulary::where('is_active', true)
            ->whereNotIn('id', $learnedIds)
            ->limit($target)
            ->get();

        if ($words->isEmpty()) {
            $words = Vocabulary::where('is_active', true)->limit($target)->get();
        }

        return [
            'words' => $words,
            'stats' => $this->getStats($user),
        ];
    }

    public function getDueForRevision(User $user): array
    {
        $dueEntries = UserVocabulary::with('vocabulary')
            ->where('user_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('next_review_at')
                    ->orWhere('next_review_at', '<=', now());
            })
            ->orderByDesc('lapses')
            ->orderBy('ease_factor')
            ->orderBy('next_review_at')
            ->limit(25)
            ->get();

        return [
            'due' => $dueEntries->map(fn (UserVocabulary $uv) => [
                'user_vocabulary_id' => $uv->id,
                'status' => $uv->status,
                'is_favorite' => $uv->is_favorite,
                'lapses' => $uv->lapses,
                'repetitions' => $uv->repetitions,
                'interval_days' => $uv->interval_days,
                'vocabulary' => $uv->vocabulary,
            ])->values(),
            'stats' => $this->getStats($user),
        ];
    }

    public function toggleFavorite(User $user, Vocabulary $vocabulary): UserVocabulary
    {
        $uv = UserVocabulary::firstOrCreate(
            ['user_id' => $user->id, 'vocabulary_id' => $vocabulary->id],
            ['status' => 'learning']
        );

        $uv->update(['is_favorite' => ! $uv->is_favorite]);

        return $uv->fresh();
    }

    public function submitReview(User $user, Vocabulary $vocabulary, int $quality, ?string $userSentence = null, ?int $responseTimeMs = null): UserVocabulary
    {
        return DB::transaction(function () use ($user, $vocabulary, $quality, $userSentence, $responseTimeMs) {
            $uv = UserVocabulary::firstOrCreate(
                ['user_id' => $user->id, 'vocabulary_id' => $vocabulary->id],
                [
                    'status' => 'new',
                    'ease_factor' => 2.50,
                    'interval_days' => 0,
                    'repetitions' => 0,
                    'lapses' => 0,
                ]
            );

            $wasLearned = in_array($uv->status, ['learned', 'mastered'], true);

            // SM-2 spaced repetition calculation
            $ef = (float) $uv->ease_factor;
            $reps = (int) $uv->repetitions;
            $interval = (int) $uv->interval_days;

            if ($quality < 3) {
                $reps = 0;
                $interval = 1;
                $uv->lapses += 1;
                $uv->status = 'learning';
            } else {
                if ($reps === 0) {
                    $interval = 1;
                } elseif ($reps === 1) {
                    $interval = 6;
                } else {
                    $interval = (int) round($interval * $ef);
                }
                $reps += 1;
                $uv->status = $reps >= 4 ? 'mastered' : 'learned';
            }

            $ef = $ef + (0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02));
            $uv->ease_factor = max(1.30, round($ef, 2));
            $uv->repetitions = $reps;
            $uv->interval_days = $interval;
            $uv->last_reviewed_at = now();
            $uv->next_review_at = now()->addDays($interval);
            $uv->save();

            VocabularyReview::create([
                'user_id' => $user->id,
                'user_vocabulary_id' => $uv->id,
                'quality_rating' => $quality,
                'response_time_ms' => $responseTimeMs,
                'user_sentence' => $userSentence,
                'reviewed_at' => now(),
            ]);

            $this->updateUserVocabMetrics($user, ! $wasLearned && in_array($uv->status, ['learned', 'mastered'], true));

            return $uv->fresh();
        });
    }

    public function getStats(User $user): array
    {
        $entries = UserVocabulary::where('user_id', $user->id)->get();

        return [
            'learned' => $entries->whereIn('status', ['learned', 'mastered'])->count(),
            'remembered' => $entries->where('repetitions', '>', 0)->where('lapses', 0)->count(),
            'forgotten' => $entries->where('lapses', '>', 0)->count(),
            'due' => $entries->filter(fn (UserVocabulary $uv) => $uv->next_review_at === null || $uv->next_review_at->lte(now()))->count(),
        ];
    }

    public function getCategories(): Collection
    {
        return Vocabulary::where('is_active', true)->distinct()->pluck('category')->sort()->values();
    }

    private function updateUserVocabMetrics(User $user, bool $newlyLearned): void
    {
        $user->loadMissing('settings');
        $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
        $today = Carbon::now($tz)->toDateString();

        $streak = LearningStreak::firstOrCreate(['user_id' => $user->id]);
        if ($newlyLearned) {
            $streak->total_words_learned += 1;
        }

        if ($streak->last_activity_date?->toDateString() !== $today) {
            $yesterday = Carbon::now($tz)->subDay()->toDateString();
            $streak->current_streak = ($streak->last_activity_date?->toDateString() === $yesterday)
                ? $streak->current_streak + 1
                : 1;
            $streak->longest_streak = max($streak->longest_streak, $streak->current_streak);
            $streak->last_activity_date = $today;
        }
        $streak->save();

        $vocabTask = LearningTask::where('user_id', $user->id)
            ->whereDate('task_date', $today)
            ->where('task_type', 'vocabulary')
            ->where('is_completed', false)
            ->first();

        if ($vocabTask) {
            $reviewedToday = VocabularyReview::where('user_id', $user->id)
                ->whereDate('reviewed_at', $today)
                ->count();
            if ($reviewedToday >= $vocabTask->target_count) {
                $vocabTask->update(['is_completed' => true]);
                TaskCompletion::create([
                    'user_id' => $user->id,
                    'learning_task_id' => $vocabTask->id,
                    'progress_count' => $vocabTask->target_count,
                    'completed_at' => now(),
                ]);
            }
        }
    }
}
