<?php

namespace App\Actions\Movie;

use App\Models\Movie;

class GetMovieDetailsAction
{
    public function execute(string $slug): Movie
    {
        return Movie::query()
            ->published()
            ->with([
                'director',
                'genres',
                'actors',
            ])
            ->where('slug', $slug)
            ->firstOrFail();
    }
}
