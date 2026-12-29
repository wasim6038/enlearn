<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSetting extends Model
{
    protected $fillable = [
        'user_id',
        'timezone',
        'morning_session_time',
        'evening_session_time',
        'morning_reminder_offset_min',
        'evening_reminder_offset_min',
        'daily_vocab_target',
        'daily_listening_minutes',
        'daily_speaking_minutes',
        'difficulty_level',
        'preferred_topics',
        'theme',
        'explanation_language',
        'notifications_enabled',
    ];

    protected function casts(): array
    {
        return [
            'preferred_topics' => 'array',
            'notifications_enabled' => 'boolean',
            'morning_reminder_offset_min' => 'integer',
            'evening_reminder_offset_min' => 'integer',
            'daily_vocab_target' => 'integer',
            'daily_listening_minutes' => 'integer',
            'daily_speaking_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
