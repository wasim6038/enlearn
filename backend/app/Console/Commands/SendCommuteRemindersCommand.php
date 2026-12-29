<?php

namespace App\Console\Commands;

use App\Models\NotificationLog;
use App\Models\User;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendCommuteRemindersCommand extends Command
{
    protected $signature = 'enlearn:send-reminders';

    protected $description = 'Dispatch scheduled morning and evening English learning reminders';

    public function handle(PushNotificationService $pushService): int
    {
        User::with('settings')->chunkById(100, function ($users) use ($pushService) {
            foreach ($users as $user) {
                $settings = $user->settings;
                if (! $settings || ! $settings->notifications_enabled) {
                    continue;
                }

                $tz = $settings->timezone ?: 'Asia/Kolkata';
                $now = Carbon::now($tz);
                $currentHm = $now->format('H:i');

                $morningStart = Carbon::parse($settings->morning_session_time, $tz);
                $morningPre = $morningStart->copy()->subMinutes($settings->morning_reminder_offset_min);

                $eveningStart = Carbon::parse($settings->evening_session_time, $tz);
                $eveningPre = $eveningStart->copy()->subMinutes($settings->evening_reminder_offset_min);

                $match = match ($currentHm) {
                    $morningPre->format('H:i') => [
                        'type' => 'morning_pre',
                        'title' => 'Morning Commute in '.$settings->morning_reminder_offset_min.' min',
                        'body' => "Good morning! Your English listening session is ready. Let's improve your English today.",
                    ],
                    $morningStart->format('H:i') => [
                        'type' => 'morning_start',
                        'title' => 'Morning English Session Starting',
                        'body' => "Tap to open your Commute Player and continue today's listening.",
                    ],
                    $eveningPre->format('H:i') => [
                        'type' => 'evening_pre',
                        'title' => 'Evening Practice in '.$settings->evening_reminder_offset_min.' min',
                        'body' => "Your evening English practice is waiting. Don't break your learning streak!",
                    ],
                    $eveningStart->format('H:i') => [
                        'type' => 'evening_start',
                        'title' => 'Evening Office English Session',
                        'body' => 'Time for your evening conversation & office English practice.',
                    ],
                    default => null,
                };

                if (! $match) {
                    continue;
                }

                $alreadySentToday = NotificationLog::where('user_id', $user->id)
                    ->where('type', $match['type'])
                    ->whereDate('created_at', $now->copy()->utc()->toDateString())
                    ->exists();

                if (! $alreadySentToday) {
                    $pushService->queueNotification($user, $match['type'], $match['title'], $match['body']);
                }
            }
        });

        return self::SUCCESS;
    }
}
