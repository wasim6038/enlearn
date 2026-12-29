<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskCompletion extends Model
{
    protected $fillable = [
        'user_id',
        'learning_task_id',
        'progress_count',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'progress_count' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(LearningTask::class, 'learning_task_id');
    }
}
