<?php

namespace App\Services;

use App\Models\LearningStreak;
use App\Models\LearningTask;
use App\Models\User;
use App\Models\UserSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class UserSetupService
{
    public function initializeUser(User $user): void
    {
        DB::transaction(function () use ($user) {
            $settings = UserSetting::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'timezone' => 'Asia/Kolkata',
                    'morning_session_time' => '09:30:00',
                    'evening_session_time' => '18:40:00',
                    'morning_reminder_offset_min' => 5,
                    'evening_reminder_offset_min' => 5,
                    'daily_vocab_target' => 10,
                    'daily_listening_minutes' => 20,
                    'daily_speaking_minutes' => 5,
                    'difficulty_level' => 'intermediate',
                    'preferred_topics' => ['Daily English Conversation', 'English for Office'],
                    'theme' => 'system',
                    'explanation_language' => 'hi_en',
                    'notifications_enabled' => true,
                ]
            );

            LearningStreak::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'current_streak' => 0,
                    'longest_streak' => 0,
                    'total_listening_seconds' => 0,
                    'total_speaking_seconds' => 0,
                    'total_words_learned' => 0,
                ]
            );

            $this->ensureTodayTasks($user, $settings);
        });
    }

    public function ensureTodayTasks(User $user, ?UserSetting $settings = null): void
    {
        $settings ??= $user->settings;
        $tz = $settings?->timezone ?? 'Asia/Kolkata';
        $today = Carbon::now($tz)->toDateString();

        $exists = LearningTask::where('user_id', $user->id)
            ->whereDate('task_date', $today)
            ->exists();

        if ($exists) {
            return;
        }

        $vocabTarget = $settings?->daily_vocab_target ?? 10;
        $listeningMins = $settings?->daily_listening_minutes ?? 20;
        $speakingMins = $settings?->daily_speaking_minutes ?? 5;

        $defaults = [
            [
                'task_type' => 'listening',
                'title' => "Listen to today's commute playlist ({$listeningMins} min)",
                'target_count' => $listeningMins,
            ],
            [
                'task_type' => 'vocabulary',
                'title' => "Learn {$vocabTarget} new vocabulary words",
                'target_count' => $vocabTarget,
            ],
            [
                'task_type' => 'sentence',
                'title' => 'Practice 10 sentence formations',
                'target_count' => 10,
            ],
            [
                'task_type' => 'speaking',
                'title' => "Speak on today's topic ({$speakingMins} min)",
                'target_count' => $speakingMins,
            ],
        ];

        foreach ($defaults as $task) {
            LearningTask::create([
                'user_id' => $user->id,
                'task_date' => $today,
                'task_type' => $task['task_type'],
                'title' => $task['title'],
                'target_count' => $task['target_count'],
                'is_completed' => false,
            ]);
        }
    }
}
