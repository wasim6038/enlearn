<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Playlist extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'Daily English Conversation',
        'English for Office',
        'Professional Communication',
        'Vocabulary Listening',
        'English Stories',
        'Pronunciation Practice',
        'Interview Preparation',
        'Business English',
        'Real-Life Conversations',
        'Listening Comprehension',
    ];

    protected $fillable = [
        'title',
        'slug',
        'category',
        'description',
        'cover_image_url',
        'difficulty_level',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(PlaylistEpisode::class)->orderBy('sequence_number');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(ListeningProgress::class);
    }
}
