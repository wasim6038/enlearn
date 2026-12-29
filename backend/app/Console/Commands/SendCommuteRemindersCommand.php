<?php

namespace App\Console\Commands;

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
        $users = User::with('settings')->get();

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

            if ($currentHm === $morningPre->format('H:i')) {
                $pushService->queueNotification(
                    $user,
                    'morning_pre',
                    'Morning Commute in '.$settings->morning_reminder_offset_min.' min',
                    "Good morning! Your English listening session is ready. Let's improve your English today."
                );
            } elseif ($currentHm === $morningStart->format('H:i')) {
                $pushService->queueNotification(
                    $user,
                    'morning_start',
                    'Morning English Session Starting',
                    'Tap to open your Commute Player and continue today\'s listening.'
                );
            } elseif ($currentHm === $eveningPre->format('H:i')) {
                $pushService->queueNotification(
                    $user,
                    'evening_pre',
                    'Evening Practice in '.$settings->evening_reminder_offset_min.' min',
                    "Your evening English practice is waiting. Don't break your learning streak!"
                );
            } elseif ($currentHm === $eveningStart->format('H:i')) {
                $pushService->queueNotification(
                    $user,
                    'evening_start',
                    'Evening Office English Session',
                    'Time for your evening conversation & office English practice.'
                );
            }
        }

        return self::SUCCESS;
    }
}
