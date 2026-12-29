<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\UserSetupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase5SpeakingTest extends TestCase
{
    use RefreshDatabase;

    public function test_speaking_topics_upload_playback_and_delete(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        app(UserSetupService::class)->initializeUser($user);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/speaking/topics')
            ->assertOk()
            ->assertJsonCount(9, 'data.topics')
            ->assertJsonPath('data.ai_analysis_configured', false);

        $file = UploadedFile::fake()->create('recording.webm', 64, 'audio/webm');

        $upload = $this->withToken($token)->post('/api/v1/speaking/records', [
            'topic_slug' => 'self-introduction',
            'topic_title' => 'Self-Introduction',
            'duration_seconds' => 45,
            'audio' => $file,
        ], ['Accept' => 'application/json']);

        $upload->assertCreated()
            ->assertJsonPath('data.duration_seconds', 45);

        $recordId = $upload->json('data.id');

        $this->withToken($token)->getJson('/api/v1/speaking/records')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($token)->postJson("/api/v1/speaking/records/{$recordId}/analyze")
            ->assertOk()
            ->assertJsonPath('data.configured', false);

        $this->withToken($token)->deleteJson("/api/v1/speaking/records/{$recordId}")
            ->assertOk();
    }
}
