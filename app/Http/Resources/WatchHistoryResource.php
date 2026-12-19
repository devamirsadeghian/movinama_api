<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WatchHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'progress_seconds' => $this->progress_seconds,
            'completed_at' => $this->completed_at,
            'last_watched_at' => $this->last_watched_at,

            'movie' => new MovieListResource(
                $this->whenLoaded('movie')
            ),
        ];
    }
}
