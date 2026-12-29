<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vocabulary extends Model
{
    use SoftDeletes;

    protected $table = 'vocabulary';

    protected $fillable = [
        'word',
        'hindi_meaning',
        'pronunciation_ipa',
        'pronunciation_audio_url',
        'part_of_speech',
        'example_sentence',
        'hindi_translation',
        'synonyms',
        'antonyms',
        'office_usage',
        'category',
        'difficulty_level',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'synonyms' => 'array',
            'antonyms' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function userEntries(): HasMany
    {
        return $this->hasMany(UserVocabulary::class, 'vocabulary_id');
    }
}
