<?php

namespace App\Services;

use App\Models\LearningTask;
use App\Models\PlaylistEpisode;
use App\Models\User;
use App\Models\Vocabulary;
use Illuminate\Support\Facades\DB;

class SyncService
{
    public function __construct(
        private readonly ListeningService $listeningService,
        private readonly TaskService $taskService,
        private readonly VocabularyService $vocabularyService
    ) {}

    public function processBatch(User $user, array $mutations): array
    {
        return DB::transaction(function () use ($user, $mutations) {
            $applied = 0;
            $skipped = 0;

            foreach ($mutations as $item) {
                $type = $item['type'] ?? '';
                $payload = $item['payload'] ?? [];

                if ($type === 'listening_progress' && ! empty($payload['episode_id'])) {
                    $episode = PlaylistEpisode::find($payload['episode_id']);
                    if ($episode) {
                        $this->listeningService->saveProgress($user, $episode, $payload);
                        $applied++;
                        continue;
                    }
                } elseif ($type === 'task_complete' && ! empty($payload['task_id'])) {
                    $task = LearningTask::where('id', $payload['task_id'])
                        ->where('user_id', $user->id)
                        ->first();
                    if ($task) {
                        $this->taskService->completeTask($user, $task, $payload['notes'] ?? null);
                        $applied++;
                        continue;
                    }
                } elseif ($type === 'vocab_review' && ! empty($payload['vocabulary_id'])) {
                    $vocab = Vocabulary::find($payload['vocabulary_id']);
                    if ($vocab && isset($payload['quality_rating'])) {
                        $this->vocabularyService->submitReview(
                            $user,
                            $vocab,
                            (int) $payload['quality_rating'],
                            $payload['user_sentence'] ?? null
                        );
                        $applied++;
                        continue;
                    }
                }

                $skipped++;
            }

            return [
                'applied' => $applied,
                'skipped' => $skipped,
            ];
        });
    }
}
