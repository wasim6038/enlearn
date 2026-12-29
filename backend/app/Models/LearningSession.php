<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningSession extends Model
{
    protected $fillable = [
        'user_id',
        'schedule_id',
        'session_date',
        'slot_type',
        'title',
        'assigned_playlist_id',
        'assigned_episode_id',
        'status',
        'scheduled_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(LearningSchedule::class, 'schedule_id');
    }

    public function assignedPlaylist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class, 'assigned_playlist_id');
    }

    public function assignedEpisode(): BelongsTo
    {
        return $this->belongsTo(PlaylistEpisode::class, 'assigned_episode_id');
    }
}
