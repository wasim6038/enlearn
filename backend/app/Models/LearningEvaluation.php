<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningEvaluation extends Model
{
    protected $fillable = [
        'user_id',
        'period_type',
        'period_start',
        'confidence_rating',
        'fluency_rating',
        'biggest_win',
        'focus_next_period',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'confidence_rating' => 'integer',
            'fluency_rating' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
