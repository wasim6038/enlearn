<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'timezone' => ['sometimes', 'timezone:all'],
            'morning_session_time' => ['sometimes', 'date_format:H:i'],
            'evening_session_time' => ['sometimes', 'date_format:H:i'],
            'morning_reminder_offset_min' => ['sometimes', 'integer', 'min:0', 'max:60'],
            'evening_reminder_offset_min' => ['sometimes', 'integer', 'min:0', 'max:60'],
            'daily_vocab_target' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'daily_listening_minutes' => ['sometimes', 'integer', 'min:5', 'max:180'],
            'daily_speaking_minutes' => ['sometimes', 'integer', 'min:1', 'max:120'],
            'difficulty_level' => ['sometimes', 'in:beginner,intermediate,advanced'],
            'preferred_topics' => ['sometimes', 'array'],
            'preferred_topics.*' => ['string', 'max:100'],
            'theme' => ['sometimes', 'in:light,dark,system'],
            'explanation_language' => ['sometimes', 'in:hi_en,en'],
            'notifications_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
