<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'timezone' => $this->timezone,
            'morning_session_time' => substr((string) $this->morning_session_time, 0, 5),
            'evening_session_time' => substr((string) $this->evening_session_time, 0, 5),
            'morning_reminder_offset_min' => $this->morning_reminder_offset_min,
            'evening_reminder_offset_min' => $this->evening_reminder_offset_min,
            'daily_vocab_target' => $this->daily_vocab_target,
            'daily_listening_minutes' => $this->daily_listening_minutes,
            'daily_speaking_minutes' => $this->daily_speaking_minutes,
            'difficulty_level' => $this->difficulty_level,
            'preferred_topics' => $this->preferred_topics ?? [],
            'theme' => $this->theme,
            'explanation_language' => $this->explanation_language,
            'notifications_enabled' => $this->notifications_enabled,
        ];
    }
}
