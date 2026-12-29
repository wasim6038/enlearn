<?php

namespace App\Services;

use App\Models\LearningTask;
use App\Models\SentenceAttempt;
use App\Models\SentenceExercise;
use App\Models\TaskCompletion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SentenceService
{
    public function listExercises(?string $type = null): Collection
    {
        $query = SentenceExercise::where('is_active', true);
        if ($type) {
            $query->where('exercise_type', $type);
        }

        return $query->orderBy('id')->get();
    }

    public function submitAttempt(User $user, SentenceExercise $exercise, string $userAnswer): array
    {
        return DB::transaction(function () use ($user, $exercise, $userAnswer) {
            $normalizedUser = $this->normalize($userAnswer);
            $normalizedTarget = $this->normalize($exercise->correct_sentence);

            $isCorrect = $normalizedUser === $normalizedTarget;
            if (! $isCorrect && $exercise->exercise_type === 'use_vocab') {
                // For open-ended vocab sentence creation, verify non-empty sentence with >= 4 words
                $isCorrect = str_word_count($userAnswer) >= 4;
            }

            $attempt = SentenceAttempt::create([
                'user_id' => $user->id,
                'sentence_exercise_id' => $exercise->id,
                'user_answer' => $userAnswer,
                'is_correct' => $isCorrect,
                'attempted_at' => now(),
            ]);

            $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
            $today = Carbon::now($tz)->toDateString();

            $task = LearningTask::where('user_id', $user->id)
                ->whereDate('task_date', $today)
                ->where('task_type', 'sentence')
                ->where('is_completed', false)
                ->first();

            if ($task) {
                $todayCount = SentenceAttempt::where('user_id', $user->id)
                    ->whereDate('attempted_at', $today)
                    ->count();
                if ($todayCount >= $task->target_count) {
                    $task->update(['is_completed' => true]);
                    TaskCompletion::create([
                        'user_id' => $user->id,
                        'learning_task_id' => $task->id,
                        'progress_count' => $task->target_count,
                        'completed_at' => now(),
                    ]);
                }
            }

            return [
                'attempt_id' => $attempt->id,
                'is_correct' => $isCorrect,
                'correct_sentence' => $exercise->correct_sentence,
                'hindi_explanation' => $exercise->hindi_explanation,
                'grammar_explanation' => $exercise->grammar_explanation,
                'alternative_expressions' => $exercise->alternative_expressions ?? [],
            ];
        });
    }

    private function normalize(string $text): string
    {
        return (string) Str::of($text)
            ->lower()
            ->replaceMatches('/[^\w\s]/u', '')
            ->squish();
    }
}
