<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SliderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'image' => $this->image,
            'link' => $this->link,

            'movie' => $this->whenLoaded('movie', function () {
                return $this->movie
                    ? new MovieListResource($this->movie)
                    : null;
            }),
        ];
    }
}

