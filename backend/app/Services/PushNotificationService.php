<?php

namespace App\Services;

use App\Jobs\SendWebPushNotificationJob;
use App\Models\NotificationLog;
use App\Models\NotificationSubscription;
use App\Models\User;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushNotificationService
{
    public function subscribe(User $user, array $data, ?string $userAgent = null): NotificationSubscription
    {
        $hash = hash('sha256', $data['endpoint']);

        return NotificationSubscription::updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'user_id' => $user->id,
                'endpoint' => $data['endpoint'],
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['content_encoding'] ?? 'aesgcm',
                'user_agent' => $userAgent ? substr($userAgent, 0, 255) : null,
                'is_active' => true,
            ]
        );
    }

    public function unsubscribe(User $user, string $endpoint): void
    {
        NotificationSubscription::where('user_id', $user->id)
            ->where('endpoint_hash', hash('sha256', $endpoint))
            ->update(['is_active' => false]);
    }

    public function queueNotification(User $user, string $type, string $title, string $body, string $url = '/commute-player'): int
    {
        $subscriptions = NotificationSubscription::where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        if ($subscriptions->isEmpty()) {
            NotificationLog::create([
                'user_id' => $user->id,
                'subscription_id' => null,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'status' => 'failed',
                'error_message' => 'No active browser push subscription.',
            ]);

            return 0;
        }

        foreach ($subscriptions as $sub) {
            $log = NotificationLog::create([
                'user_id' => $user->id,
                'subscription_id' => $sub->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'status' => 'queued',
            ]);

            SendWebPushNotificationJob::dispatch($sub->id, $log->id, [
                'title' => $title,
                'body' => $body,
                'url' => $url,
            ]);
        }

        return $subscriptions->count();
    }

    public function deliver(NotificationSubscription $sub, NotificationLog $log, array $payload): void
    {
        $publicKey = config('webpush.vapid.public_key');
        $privateKey = config('webpush.vapid.private_key');

        if (empty($publicKey) || empty($privateKey)) {
            $log->update([
                'status' => 'failed',
                'error_message' => 'VAPID keys are not configured in environment.',
            ]);

            return;
        }

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => config('webpush.vapid.subject'),
                    'publicKey' => $publicKey,
                    'privateKey' => $privateKey,
                ],
            ]);

            $subscription = Subscription::create([
                'endpoint' => $sub->endpoint,
                'publicKey' => $sub->public_key,
                'authToken' => $sub->auth_token,
                'contentEncoding' => $sub->content_encoding,
            ]);

            $report = $webPush->sendOneNotification($subscription, json_encode($payload));

            if ($report->isSuccess()) {
                $sub->update(['last_used_at' => now()]);
                $log->update(['status' => 'sent', 'sent_at' => now()]);
            } else {
                if ($report->isSubscriptionExpired()) {
                    $sub->update(['is_active' => false]);
                }
                $log->update([
                    'status' => 'failed',
                    'error_message' => $report->getReason(),
                ]);
            }
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
