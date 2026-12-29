<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SentenceAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'sentence_exercise_id',
        'user_answer',
        'is_correct',
        'attempted_at',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'attempted_at' => 'datetime',
        ];
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(SentenceExercise::class, 'sentence_exercise_id');
    }
}
