<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningStreak extends Model
{
    protected $fillable = [
        'user_id',
        'current_streak',
        'longest_streak',
        'last_activity_date',
        'total_listening_seconds',
        'total_speaking_seconds',
        'total_words_learned',
    ];

    protected function casts(): array
    {
        return [
            'last_activity_date' => 'date',
            'current_streak' => 'integer',
            'longest_streak' => 'integer',
            'total_listening_seconds' => 'integer',
            'total_speaking_seconds' => 'integer',
            'total_words_learned' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
