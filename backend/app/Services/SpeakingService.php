<?php

namespace App\Services;

use App\Models\LearningStreak;
use App\Models\LearningTask;
use App\Models\SpeakingRecord;
use App\Models\TaskCompletion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SpeakingService
{
    public const TOPICS = [
        [
            'slug' => 'self-introduction',
            'title' => 'Self-Introduction',
            'prompt' => 'Introduce yourself, your current role, one recent achievement, and what you are learning next.',
            'suggested_vocabulary' => ['currently', 'previously', 'streamline', 'collaborate', 'focused on'],
            'example_sentences' => [
                'Currently, I work as a software developer focusing on web applications.',
                'Recently, I helped streamline our weekly reporting process.',
            ],
        ],
        [
            'slug' => 'daily-routine',
            'title' => 'Describe Your Daily Routine',
            'prompt' => 'Walk through your morning commute, workday rhythm, and evening wrap-up in clear sequence.',
            'suggested_vocabulary' => ['commute', 'prioritize', 'consistent', 'wrap up', 'recharge'],
            'example_sentences' => [
                'During my morning commute at 9:30 AM, I listen to a short English lesson.',
                'I wrap up my tasks by 6:30 PM and review new vocabulary on my way home.',
            ],
        ],
        [
            'slug' => 'current-work',
            'title' => 'Explain Your Current Work',
            'prompt' => 'Explain what your team builds and what your main responsibilities are in simple terms.',
            'suggested_vocabulary' => ['ownership', 'deliverables', 'coordinate', 'bandwidth', 'deadline'],
            'example_sentences' => [
                'My primary responsibility is building reliable APIs and user interfaces.',
                'I coordinate closely with designers and QA before each release.',
            ],
        ],
        [
            'slug' => 'technical-project',
            'title' => 'Explain a Technical Project',
            'prompt' => 'Describe a project you built: the problem, architecture choices, and measurable result.',
            'suggested_vocabulary' => ['architecture', 'bottleneck', 'mitigate', 'feasible', 'scalable'],
            'example_sentences' => [
                'To mitigate slow queries, we added database indexes and caching.',
                'The main bottleneck was offline synchronization, which we solved using IndexedDB.',
            ],
        ],
        [
            'slug' => 'hobbies',
            'title' => 'Talk About Your Hobbies',
            'prompt' => 'Share what you enjoy doing on weekends and why it helps you unwind.',
            'suggested_vocabulary' => ['unwind', 'curious', 'routine', 'occasionally', 'energizing'],
            'example_sentences' => [
                'On weekends, I enjoy reading and going for long walks to unwind.',
            ],
        ],
        [
            'slug' => 'problem-solution',
            'title' => 'Describe a Problem and Its Solution',
            'prompt' => 'Explain a challenge you faced recently and the exact steps you took to resolve it.',
            'suggested_vocabulary' => ['root cause', 'investigate', 'proactive', 'resolve', 'prevent'],
            'example_sentences' => [
                'Once we identified the root cause, we added automated checks to prevent it from happening again.',
            ],
        ],
        [
            'slug' => 'express-opinions',
            'title' => 'Express Opinions Politely',
            'prompt' => 'Share your view on remote vs. hybrid work using structured points and respectful phrasing.',
            'suggested_vocabulary' => ['in my view', 'on the other hand', 'align', 'balance', 'trade-off'],
            'example_sentences' => [
                'In my view, hybrid work balances deep focus with in-person collaboration.',
            ],
        ],
        [
            'slug' => 'office-communication',
            'title' => 'Office Communication',
            'prompt' => 'Practice giving a concise status update and asking for clarification in a meeting.',
            'suggested_vocabulary' => ['clarify', 'heads-up', 'concise', 'follow up', 'escalate'],
            'example_sentences' => [
                'Just to clarify, are we targeting Friday afternoon for the final review?',
            ],
        ],
        [
            'slug' => 'interview-preparation',
            'title' => 'Interview Preparation',
            'prompt' => 'Answer: "Tell me about a time you took ownership of a difficult task."',
            'suggested_vocabulary' => ['take ownership', 'initiative', 'outcome', 'lesson learned'],
            'example_sentences' => [
                'I took ownership of the release checklist and coordinated with every team to ship on time.',
            ],
        ],
    ];

    public function storeRecording(User $user, array $data, UploadedFile $audioFile): SpeakingRecord
    {
        return DB::transaction(function () use ($user, $data, $audioFile) {
            $path = $audioFile->store("speaking/{$user->id}", 'local');
            $duration = (int) $data['duration_seconds'];

            $record = SpeakingRecord::create([
                'user_id' => $user->id,
                'topic_slug' => $data['topic_slug'],
                'topic_title' => $data['topic_title'],
                'audio_path' => $path,
                'duration_seconds' => $duration,
                'transcript_text' => $data['transcript_text'] ?? null,
                'recorded_at' => now(),
            ]);

            $this->updateSpeakingMetrics($user, $duration);

            return $record->fresh();
        });
    }

    public function deleteRecording(SpeakingRecord $record): void
    {
        DB::transaction(function () use ($record) {
            if ($record->audio_path && Storage::disk('local')->exists($record->audio_path)) {
                Storage::disk('local')->delete($record->audio_path);
            }
            $record->delete();
        });
    }

    private function updateSpeakingMetrics(User $user, int $durationSeconds): void
    {
        $user->loadMissing('settings');
        $tz = $user->settings?->timezone ?? 'Asia/Kolkata';
        $today = Carbon::now($tz)->toDateString();

        $streak = LearningStreak::firstOrCreate(['user_id' => $user->id]);
        $streak->total_speaking_seconds += max(0, $durationSeconds);

        if ($streak->last_activity_date?->toDateString() !== $today) {
            $yesterday = Carbon::now($tz)->subDay()->toDateString();
            $streak->current_streak = ($streak->last_activity_date?->toDateString() === $yesterday)
                ? $streak->current_streak + 1
                : 1;
            $streak->longest_streak = max($streak->longest_streak, $streak->current_streak);
            $streak->last_activity_date = $today;
        }
        $streak->save();

        $speakingTask = LearningTask::where('user_id', $user->id)
            ->whereDate('task_date', $today)
            ->where('task_type', 'speaking')
            ->where('is_completed', false)
            ->first();

        if ($speakingTask) {
            $todaySeconds = SpeakingRecord::where('user_id', $user->id)
                ->whereDate('recorded_at', $today)
                ->sum('duration_seconds');

            if ($todaySeconds >= ($speakingTask->target_count * 60) || $durationSeconds >= 10) {
                $speakingTask->update(['is_completed' => true]);
                TaskCompletion::create([
                    'user_id' => $user->id,
                    'learning_task_id' => $speakingTask->id,
                    'progress_count' => $speakingTask->target_count,
                    'completed_at' => now(),
                ]);
            }
        }
    }
}
