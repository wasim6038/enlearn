<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\UserSetupService;
use Database\Seeders\PlaylistSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4SchedulePushTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_engine_and_push_subscription_lifecycle(): void
    {
        $this->seed(PlaylistSeeder::class);

        $user = User::factory()->create();
        app(UserSetupService::class)->initializeUser($user);
        $token = $user->createToken('test')->plainTextToken;

        // 1. Today's morning & evening sessions auto-created without duplicates
        $sessionsRes = $this->withToken($token)->getJson('/api/v1/sessions/today')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $sessionId = $sessionsRes->json('data.0.id');

        // 2. Reschedule session
        $this->withToken($token)->postJson("/api/v1/sessions/{$sessionId}/reschedule", [
            'start_time' => '10:00',
        ])->assertOk()
            ->assertJsonPath('data.status', 'rescheduled');

        // 3. Complete session
        $this->withToken($token)->postJson("/api/v1/sessions/{$sessionId}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        // 4. Push subscribe, test notification, and logs
        $this->withToken($token)->postJson('/api/v1/notifications/subscribe', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/sample-endpoint-123',
            'keys' => [
                'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8p8REfX0',
                'auth' => 'tBHItJI5svbpez7KI4CCXg',
            ],
        ])->assertCreated();

        $this->withToken($token)->postJson('/api/v1/notifications/test')
            ->assertOk()
            ->assertJsonPath('data.queued_count', 1);

        $this->withToken($token)->getJson('/api/v1/notifications/logs')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
