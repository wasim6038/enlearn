<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class SpeakingRecord extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'topic_slug',
        'topic_title',
        'audio_path',
        'duration_seconds',
        'transcript_text',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assessment(): HasOne
    {
        return $this->hasOne(SpeakingAssessment::class);
    }
}
