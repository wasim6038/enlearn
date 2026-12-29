<?php

use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ListeningController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PlaylistController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\SentenceController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\SpeakingController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\VocabularyController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->middleware('throttle:auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);

        Route::get('dashboard', [DashboardController::class, 'index']);

        Route::get('settings', [SettingsController::class, 'show']);
        Route::put('settings', [SettingsController::class, 'update']);

        Route::get('playlists', [PlaylistController::class, 'index']);
        Route::get('playlists/{slug}', [PlaylistController::class, 'show']);
        Route::get('episodes/{episode}', [ListeningController::class, 'showEpisode']);
        Route::post('episodes/{episode}/progress', [ListeningController::class, 'saveProgress']);
        Route::get('listening/history', [ListeningController::class, 'history']);

        Route::get('vocabulary', [VocabularyController::class, 'index']);
        Route::get('vocabulary/daily', [VocabularyController::class, 'daily']);
        Route::get('vocabulary/due', [VocabularyController::class, 'due']);
        Route::post('vocabulary/{vocabulary}/favorite', [VocabularyController::class, 'favorite']);
        Route::post('vocabulary/{vocabulary}/review', [VocabularyController::class, 'review']);

        Route::get('sentences/exercises', [SentenceController::class, 'index']);
        Route::post('sentences/exercises/{exercise}/submit', [SentenceController::class, 'submit']);

        Route::get('tasks/today', [TaskController::class, 'today']);
        Route::post('tasks/{task}/complete', [TaskController::class, 'complete']);
        Route::get('tasks/history', [TaskController::class, 'history']);

        Route::get('schedules', [ScheduleController::class, 'index']);
        Route::put('schedules/{schedule}', [ScheduleController::class, 'update']);
        Route::get('sessions/today', [ScheduleController::class, 'todaySessions']);
        Route::post('sessions/{session}/reschedule', [ScheduleController::class, 'reschedule']);
        Route::post('sessions/{session}/complete', [ScheduleController::class, 'completeSession']);

        Route::get('notifications/vapid-public-key', [NotificationController::class, 'vapidKey']);
        Route::post('notifications/subscribe', [NotificationController::class, 'subscribe']);
        Route::delete('notifications/unsubscribe', [NotificationController::class, 'unsubscribe']);
        Route::post('notifications/test', [NotificationController::class, 'test']);
        Route::get('notifications/logs', [NotificationController::class, 'logs']);

        Route::get('speaking/topics', [SpeakingController::class, 'topics']);
        Route::get('speaking/records', [SpeakingController::class, 'index']);
        Route::post('speaking/records', [SpeakingController::class, 'store']);
        Route::get('speaking/records/{record}/audio', [SpeakingController::class, 'audio']);
        Route::post('speaking/records/{record}/analyze', [SpeakingController::class, 'analyze']);
        Route::delete('speaking/records/{record}', [SpeakingController::class, 'destroy']);

        Route::get('analytics/weekly', [AnalyticsController::class, 'weekly']);
        Route::get('analytics/monthly', [AnalyticsController::class, 'monthly']);
        Route::post('analytics/evaluations', [AnalyticsController::class, 'storeEvaluation']);

        Route::post('sync', [SyncController::class, 'sync']);
    });
});
