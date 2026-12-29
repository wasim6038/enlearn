<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningTask extends Model
{
    protected $fillable = [
        'user_id',
        'task_date',
        'task_type',
        'title',
        'target_count',
        'reference_id',
        'is_completed',
    ];

    protected function casts(): array
    {
        return [
            'task_date' => 'date',
            'target_count' => 'integer',
            'is_completed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function completions(): HasMany
    {
        return $this->hasMany(TaskCompletion::class);
    }
}
