<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MoviePlaybackResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'movie_id' => $this->id,
            'title_fa' => $this->title_fa,
            'title_en' => $this->title_en,
            'video_url' => $this->video_url,
            'duration' => $this->duration,
        ];
    }
}
