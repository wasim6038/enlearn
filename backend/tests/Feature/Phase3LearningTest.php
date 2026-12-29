<?php

namespace Tests\Feature;

use App\Models\SentenceExercise;
use App\Models\User;
use App\Models\Vocabulary;
use App\Services\UserSetupService;
use Database\Seeders\SentenceExerciseSeeder;
use Database\Seeders\VocabularySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3LearningTest extends TestCase
{
    use RefreshDatabase;

    public function test_vocabulary_srs_sentence_exercises_and_tasks(): void
    {
        $this->seed([VocabularySeeder::class, SentenceExerciseSeeder::class]);

        $user = User::factory()->create();
        app(UserSetupService::class)->initializeUser($user);
        $token = $user->createToken('test')->plainTextToken;

        // 1. Vocabulary daily & review (SM-2)
        $this->withToken($token)->getJson('/api/v1/vocabulary/daily')
            ->assertOk()
            ->assertJsonStructure(['data' => ['words', 'stats']]);

        $vocab = Vocabulary::firstOrFail();

        $this->withToken($token)->postJson("/api/v1/vocabulary/{$vocab->id}/favorite")
            ->assertOk()
            ->assertJsonPath('data.is_favorite', true);

        $this->withToken($token)->postJson("/api/v1/vocabulary/{$vocab->id}/review", [
            'quality_rating' => 5,
            'user_sentence' => 'We streamlined the onboarding flow.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'learned')
            ->assertJsonPath('data.interval_days', 1);

        // 2. Sentence exercise submission
        $exercise = SentenceExercise::where('exercise_type', 'fix_grammar')->firstOrFail();
        $this->withToken($token)->postJson("/api/v1/sentences/exercises/{$exercise->id}/submit", [
            'user_answer' => $exercise->correct_sentence,
        ])->assertOk()
            ->assertJsonPath('data.is_correct', true);

        // 3. Daily tasks list & completion
        $tasksRes = $this->withToken($token)->getJson('/api/v1/tasks/today')->assertOk();
        $firstTaskId = $tasksRes->json('data.0.id');

        $this->withToken($token)->postJson("/api/v1/tasks/{$firstTaskId}/complete")
            ->assertOk()
            ->assertJsonPath('data.is_completed', true);
    }
}
