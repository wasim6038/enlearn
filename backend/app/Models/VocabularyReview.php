<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VocabularyReview extends Model
{
    protected $fillable = [
        'user_id',
        'user_vocabulary_id',
        'quality_rating',
        'response_time_ms',
        'user_sentence',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'quality_rating' => 'integer',
            'response_time_ms' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function userVocabulary(): BelongsTo
    {
        return $this->belongsTo(UserVocabulary::class, 'user_vocabulary_id');
    }
}
