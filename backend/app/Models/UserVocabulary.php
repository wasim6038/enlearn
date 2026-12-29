<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserVocabulary extends Model
{
    protected $table = 'user_vocabulary';

    protected $fillable = [
        'user_id',
        'vocabulary_id',
        'status',
        'is_favorite',
        'ease_factor',
        'interval_days',
        'repetitions',
        'lapses',
        'next_review_at',
        'last_reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_favorite' => 'boolean',
            'ease_factor' => 'float',
            'interval_days' => 'integer',
            'repetitions' => 'integer',
            'lapses' => 'integer',
            'next_review_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vocabulary(): BelongsTo
    {
        return $this->belongsTo(Vocabulary::class, 'vocabulary_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(VocabularyReview::class, 'user_vocabulary_id');
    }
}
