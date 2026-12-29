<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListeningProgress extends Model
{
    protected $table = 'listening_progress';

    protected $fillable = [
        'user_id',
        'episode_id',
        'playlist_id',
        'last_position_seconds',
        'listened_seconds_total',
        'completion_percentage',
        'is_completed',
        'completed_at',
        'play_count',
        'client_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'last_position_seconds' => 'integer',
            'listened_seconds_total' => 'integer',
            'completion_percentage' => 'integer',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
            'play_count' => 'integer',
            'client_updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(PlaylistEpisode::class, 'episode_id');
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }
}
