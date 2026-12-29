<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EpisodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'playlist_id' => $this->playlist_id,
            'sequence_number' => $this->sequence_number,
            'title' => $this->title,
            'description' => $this->description,
            'audio_url' => $this->audio_url,
            'duration_seconds' => $this->duration_seconds,
            'transcript' => $this->transcript,
            'hindi_explanation' => $this->hindi_explanation,
            'difficulty_level' => $this->difficulty_level,
            'is_offline_allowed' => $this->is_offline_allowed,
            'playlist' => $this->whenLoaded('playlist', fn () => [
                'id' => $this->playlist->id,
                'title' => $this->playlist->title,
                'slug' => $this->playlist->slug,
                'category' => $this->playlist->category,
            ]),
        ];
    }
}
