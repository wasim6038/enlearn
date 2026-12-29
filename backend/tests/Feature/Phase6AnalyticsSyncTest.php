<?php

namespace Tests\Feature;

use App\Models\LearningTask;
use App\Models\PlaylistEpisode;
use App\Models\User;
use App\Services\UserSetupService;
use Database\Seeders\PlaylistSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6AnalyticsSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_monthly_analytics_evaluation_and_offline_sync(): void
    {
        $this->seed(PlaylistSeeder::class);

        $user = User::factory()->create();
        app(UserSetupService::class)->initializeUser($user);
        $token = $user->createToken('test')->plainTextToken;

        $episode = PlaylistEpisode::firstOrFail();
        $task = LearningTask::where('user_id', $user->id)->firstOrFail();

        // 1. Offline batch sync
        $this->withToken($token)->postJson('/api/v1/sync', [
            'mutations' => [
                [
                    'type' => 'listening_progress',
                    'payload' => [
                        'episode_id' => $episode->id,
                        'last_position_seconds' => 15,
                        'delta_seconds' => 15,
                        'is_completed' => true,
                    ],
                ],
                [
                    'type' => 'task_complete',
                    'payload' => [
                        'task_id' => $task->id,
                    ],
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.applied', 2)
            ->assertJsonPath('data.skipped', 0);

        // 2. Weekly & monthly analytics
        $this->withToken($token)->getJson('/api/v1/analytics/weekly')
            ->assertOk()
            ->assertJsonCount(7, 'data.series')
            ->assertJsonStructure(['data' => ['summary', 'series', 'evaluations']]);

        $this->withToken($token)->getJson('/api/v1/analytics/monthly')
            ->assertOk()
            ->assertJsonCount(30, 'data.series');

        // 3. Save self-evaluation
        $this->withToken($token)->postJson('/api/v1/analytics/evaluations', [
            'period_type' => 'weekly',
            'confidence_rating' => 4,
            'fluency_rating' => 3,
            'biggest_win' => 'Spoke smoothly during Monday standup.',
            'focus_next_period' => 'Use more transition phrases.',
        ])->assertCreated()
            ->assertJsonPath('data.confidence_rating', 4);
    }
}
