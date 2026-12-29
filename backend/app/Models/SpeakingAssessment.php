<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpeakingAssessment extends Model
{
    protected $fillable = [
        'speaking_record_id',
        'user_id',
        'provider',
        'grammar_score',
        'vocabulary_score',
        'pronunciation_score',
        'feedback_json',
        'improved_sentences_json',
    ];

    protected function casts(): array
    {
        return [
            'grammar_score' => 'integer',
            'vocabulary_score' => 'integer',
            'pronunciation_score' => 'integer',
            'feedback_json' => 'array',
            'improved_sentences_json' => 'array',
        ];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(SpeakingRecord::class, 'speaking_record_id');
    }
}
