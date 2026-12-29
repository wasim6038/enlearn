<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningSchedule extends Model
{
    protected $fillable = [
        'user_id',
        'slot_type',
        'title',
        'start_time',
        'learning_category',
        'preferred_playlist_id',
        'target_duration_minutes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'target_duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function preferredPlaylist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class, 'preferred_playlist_id');
    }
}
