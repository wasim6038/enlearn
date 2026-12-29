<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\NotificationSubscription;
use App\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private readonly PushNotificationService $pushService) {}

    public function vapidKey(Request $request): JsonResponse
    {
        $hasActiveSub = NotificationSubscription::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->exists();

        return response()->json([
            'data' => [
                'public_key' => config('webpush.vapid.public_key'),
                'is_subscribed' => $hasActiveSub,
            ],
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
            'keys.p256dh' => ['required', 'string'],
            'keys.auth' => ['required', 'string'],
            'content_encoding' => ['sometimes', 'string', 'max:32'],
        ]);

        $sub = $this->pushService->subscribe(
            $request->user(),
            $validated,
            $request->userAgent()
        );

        return response()->json([
            'data' => ['id' => $sub->id, 'is_active' => $sub->is_active],
            'message' => 'Push notifications enabled for this device.',
        ], 201);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string'],
        ]);

        $this->pushService->unsubscribe($request->user(), $validated['endpoint']);

        return response()->json([
            'data' => null,
            'message' => 'Push notifications disabled for this device.',
        ]);
    }

    public function test(Request $request): JsonResponse
    {
        $queued = $this->pushService->queueNotification(
            $request->user(),
            'test',
            'My English Journey',
            'Test reminder: Your daily English session is ready!',
            '/commute-player'
        );

        return response()->json([
            'data' => ['queued_count' => $queued],
            'message' => $queued > 0
                ? 'Test notification queued.'
                : 'No active device subscription found. Enable push notifications first.',
        ]);
    }

    public function logs(Request $request): JsonResponse
    {
        $logs = NotificationLog::where('user_id', $request->user()->id)
            ->latest()
            ->limit(25)
            ->get();

        return response()->json([
            'data' => $logs,
        ]);
    }
}
