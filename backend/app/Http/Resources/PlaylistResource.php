<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlaylistResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'category' => $this->category,
            'description' => $this->description,
            'difficulty_level' => $this->difficulty_level,
            'episodes_count' => $this->episodes_count ?? $this->episodes()->count(),
            'completed_episodes_count' => $this->completed_episodes_count ?? 0,
            'next_episode_id' => $this->next_episode_id ?? null,
        ];
    }
}
