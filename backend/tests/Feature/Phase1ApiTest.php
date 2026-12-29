<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_fetch_dashboard_and_settings(): void
    {
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'name' => 'Aarav Sharma',
            'email' => 'aarav@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $registerResponse->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email', 'settings'],
                    'token',
                ],
                'message',
            ]);

        $token = $registerResponse->json('data.token');

        $dashboardResponse = $this->withToken($token)->getJson('/api/v1/dashboard');
        $dashboardResponse->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'today_progress' => ['percentage', 'completed_tasks', 'total_tasks'],
                    'daily_goal' => ['listening_minutes', 'vocab_target', 'speaking_minutes'],
                    'stats' => [
                        'current_streak',
                        'longest_streak',
                        'total_vocabulary_learned',
                        'total_listening_minutes',
                        'speaking_practice_minutes',
                    ],
                    'tasks',
                    'upcoming_session' => ['slot', 'title', 'category', 'scheduled_time', 'status'],
                    'recent_activities',
                    'weekly_chart',
                ],
            ]);

        $settingsUpdate = $this->withToken($token)->putJson('/api/v1/settings', [
            'daily_vocab_target' => 15,
            'theme' => 'dark',
            'morning_session_time' => '09:15',
        ]);

        $settingsUpdate->assertOk()
            ->assertJsonPath('data.daily_vocab_target', 15)
            ->assertJsonPath('data.theme', 'dark')
            ->assertJsonPath('data.morning_session_time', '09:15');
    }

    public function test_user_can_login_and_logout(): void
    {
        User::factory()->create([
            'email' => 'maya@example.com',
            'password' => 'password123',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'maya@example.com',
            'password' => 'password123',
        ]);

        $login->assertOk()->assertJsonStructure(['data' => ['user', 'token']]);
        $token = $login->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    }

    public function test_protected_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/settings')->assertUnauthorized();
    }
}
