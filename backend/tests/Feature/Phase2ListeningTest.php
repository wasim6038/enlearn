<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\User;
use App\Services\UserSetupService;
use Database\Seeders\PlaylistSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2ListeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_playlists_sequential_progression_and_history(): void
    {
        $this->seed(PlaylistSeeder::class);

        $user = User::factory()->create();
        app(UserSetupService::class)->initializeUser($user);
        $token = $user->createToken('test')->plainTextToken;

        // 1. List playlists (all 10 categories)
        $listRes = $this->withToken($token)->getJson('/api/v1/playlists');
        $listRes->assertOk()
            ->assertJsonCount(10, 'data.categories')
            ->assertJsonCount(10, 'data.playlists');

        $firstPlaylist = Playlist::orderBy('sort_order')->firstOrFail();

        // 2. Playlist details: episode 1 unlocked, episode 2 locked initially
        $detailRes = $this->withToken($token)->getJson("/api/v1/playlists/{$firstPlaylist->slug}");
        $detailRes->assertOk()
            ->assertJsonPath('data.episodes.0.is_locked', false)
            ->assertJsonPath('data.episodes.1.is_locked', true);

        $ep1Id = $detailRes->json('data.episodes.0.id');
        $ep2Id = $detailRes->json('data.episodes.1.id');

        // 3. Save partial progress on episode 1
        $this->withToken($token)->postJson("/api/v1/episodes/{$ep1Id}/progress", [
            'last_position_seconds' => 6,
            'delta_seconds' => 6,
            'started_new_play' => true,
        ])->assertOk()
            ->assertJsonPath('data.is_completed', false)
            ->assertJsonPath('data.last_position_seconds', 6);

        // 4. Complete episode 1 -> unlocks episode 2
        $this->withToken($token)->postJson("/api/v1/episodes/{$ep1Id}/progress", [
            'last_position_seconds' => 15,
            'delta_seconds' => 9,
            'is_completed' => true,
        ])->assertOk()
            ->assertJsonPath('data.is_completed', true)
            ->assertJsonPath('data.completion_percentage', 100);

        $afterComplete = $this->withToken($token)->getJson("/api/v1/playlists/{$firstPlaylist->slug}");
        $afterComplete->assertOk()
            ->assertJsonPath('data.next_episode_id', $ep2Id)
            ->assertJsonPath('data.episodes.1.is_locked', false);

        // 5. History endpoint returns episode 1
        $this->withToken($token)->getJson('/api/v1/listening/history')
            ->assertOk()
            ->assertJsonPath('data.0.episode_id', $ep1Id)
            ->assertJsonPath('data.0.is_completed', true);
    }
}
