<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use App\Models\NotificationSubscription;
use App\Services\PushNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWebPushNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $subscriptionId,
        public readonly int $logId,
        public readonly array $payload
    ) {}

    public function handle(PushNotificationService $pushService): void
    {
        $sub = NotificationSubscription::find($this->subscriptionId);
        $log = NotificationLog::find($this->logId);

        if (! $sub || ! $log) {
            return;
        }

        $pushService->deliver($sub, $log, $this->payload);
    }
}
