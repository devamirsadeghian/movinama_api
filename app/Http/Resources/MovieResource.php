<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovieResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'title_fa' => $this->title_fa,
            'title_en' => $this->title_en,
            'slug' => $this->slug,
            'description' => $this->description,

            'poster' => $this->poster,
            'backdrop' => $this->backdrop,
            'trailer_url' => $this->trailer_url,

            'release_year' => $this->release_year,
            'duration' => $this->duration,

            'imdb' => [
                'id' => $this->imdb_id,
                'rating' => $this->imdb_rating,
            ],

            'age_rating' => $this->age_rating,

//            'status' => $this->status,
//            'is_featured' => $this->is_featured,

            'director' => $this->whenLoaded('director', function () {
                return [
                    'id' => $this->director?->id,
                    'name' => $this->director?->name,
                ];
            }),

            'genres' => GenreResource::collection(
                $this->whenLoaded('genres')
            ),

            'actors' => ActorResource::collection(
                $this->whenLoaded('actors')
            ),
        ];
    }
}
