<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LearningSchedule;
use App\Models\LearningSession;
use App\Services\ScheduleEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __construct(private readonly ScheduleEngineService $scheduleEngine) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->scheduleEngine->ensureDefaultSchedules($request->user()),
        ]);
    }

    public function update(Request $request, LearningSchedule $schedule): JsonResponse
    {
        abort_unless($schedule->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'learning_category' => ['sometimes', 'string', 'max:100'],
            'preferred_playlist_id' => ['nullable', 'exists:playlists,id'],
            'target_duration_minutes' => ['sometimes', 'integer', 'min:5', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['start_time'])) {
            $validated['start_time'] .= ':00';
        }

        $schedule->update($validated);

        return response()->json([
            'data' => $schedule->fresh('preferredPlaylist:id,title,slug,category'),
            'message' => 'Schedule updated.',
        ]);
    }

    public function todaySessions(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->scheduleEngine->getTodaySessions($request->user()),
        ]);
    }

    public function reschedule(Request $request, LearningSession $session): JsonResponse
    {
        abort_unless($session->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'start_time' => ['required', 'date_format:H:i'],
            'session_date' => ['nullable', 'date'],
        ]);

        $updated = $this->scheduleEngine->rescheduleSession(
            $session,
            $validated['start_time'],
            $validated['session_date'] ?? null
        );

        return response()->json([
            'data' => $updated,
            'message' => 'Session rescheduled.',
        ]);
    }

    public function completeSession(Request $request, LearningSession $session): JsonResponse
    {
        abort_unless($session->user_id === $request->user()->id, 403);

        return response()->json([
            'data' => $this->scheduleEngine->completeSession($session),
            'message' => 'Session completed.',
        ]);
    }
}
