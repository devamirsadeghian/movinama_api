<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovieAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title_fa' => $this->title_fa,
            'title_en' => $this->title_en,
            'slug' => $this->slug,
            'description' => $this->description,

            'poster' => $this->poster
                ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->poster)
                : null,

            'backdrop' => $this->backdrop
                ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->backdrop)
                : null,

            'trailer_url' => $this->trailer_url,
            'video_url' => $this->video_url,
            'release_year' => $this->release_year,
            'duration' => $this->duration,

            'imdb' => [
                'id' => $this->imdb_id,
                'rating' => $this->imdb_rating,
            ],

            'age_rating' => $this->age_rating,
            'status' => $this->status,
            'is_featured' => $this->is_featured,
            'views_count' => $this->views_count,

            'director' => $this->whenLoaded('director', function () {
                return $this->director
                    ? [
                        'id' => $this->director->id,
                        'name' => $this->director->name,
                    ]
                    : null;
            }),

            'genres' => $this->whenLoaded('genres', function () {
                return $this->genres->map(fn ($genre) => [
                    'id' => $genre->id,
                    'name_fa' => $genre->name_fa,
                    'name_en' => $genre->name_en,
                ]);
            }),

            'actors' => $this->whenLoaded('actors', function () {
                return $this->actors->map(fn ($actor) => [
                    'id' => $actor->id,
                    'name' => $actor->name,
                ]);
            }),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}
