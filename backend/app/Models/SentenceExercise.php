<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SentenceExercise extends Model
{
    protected $fillable = [
        'exercise_type',
        'difficulty_level',
        'prompt_text',
        'original_sentence',
        'word_bank',
        'correct_sentence',
        'hindi_explanation',
        'grammar_explanation',
        'alternative_expressions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'word_bank' => 'array',
            'alternative_expressions' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
