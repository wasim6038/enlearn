<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlaylistEpisode extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'playlist_id',
        'sequence_number',
        'title',
        'description',
        'audio_url',
        'duration_seconds',
        'transcript',
        'hindi_explanation',
        'difficulty_level',
        'is_offline_allowed',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'duration_seconds' => 'integer',
            'is_offline_allowed' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    public function progressRecords(): HasMany
    {
        return $this->hasMany(ListeningProgress::class, 'episode_id');
    }
}
