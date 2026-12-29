<?php

namespace App\Services;

use App\Models\LearningStreak;
use App\Models\LearningTask;
use App\Models\TaskCompletion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TaskService
{
    public function __construct(private readonly UserSetupService $userSetupService) {}

    public function getTodayTasks(User $user): Collection
    {
        $user->loadMissing('settings');
        $this->userSetupService->ensureTodayTasks($user, $user->settings);
        $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
        $today = Carbon::now($tz)->toDateString();

        return LearningTask::where('user_id', $user->id)
            ->whereDate('task_date', $today)
            ->orderBy('id')
            ->get();
    }

    public function completeTask(User $user, LearningTask $task, ?string $notes = null): LearningTask
    {
        return DB::transaction(function () use ($user, $task, $notes) {
            if (! $task->is_completed) {
                $task->update(['is_completed' => true]);

                TaskCompletion::create([
                    'user_id' => $user->id,
                    'learning_task_id' => $task->id,
                    'progress_count' => $task->target_count,
                    'completed_at' => now(),
                    'notes' => $notes,
                ]);

                $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
                $today = Carbon::now($tz)->toDateString();
                $streak = LearningStreak::firstOrCreate(['user_id' => $user->id]);
                if ($streak->last_activity_date?->toDateString() !== $today) {
                    $yesterday = Carbon::now($tz)->subDay()->toDateString();
                    $streak->current_streak = ($streak->last_activity_date?->toDateString() === $yesterday)
                        ? $streak->current_streak + 1
                        : 1;
                    $streak->longest_streak = max($streak->longest_streak, $streak->current_streak);
                    $streak->last_activity_date = $today;
                    $streak->save();
                }
            }

            return $task->fresh();
        });
    }

    public function getHistory(User $user): Collection
    {
        return TaskCompletion::with('task:id,title,task_type,task_date')
            ->where('user_id', $user->id)
            ->latest('completed_at')
            ->limit(30)
            ->get();
    }
}
