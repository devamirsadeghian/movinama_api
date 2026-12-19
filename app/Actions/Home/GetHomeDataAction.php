<?php

namespace App\Actions\Home;

use App\Models\Movie;
use App\Models\Genre;
use App\Support\Keys;

class GetHomeDataAction
{
    public function execute(): array
    {
        $featuredMovies = Movie::query()
            ->published()
            ->featured()
            ->latest()
            ->take(6)
            ->get();

        $latestMovies = Movie::query()
            ->published()
            ->latest()
            ->take(12)
            ->get();

        $genres = Genre::query()
            ->active()
            ->orderBy('sort_order')
            ->take(12)
            ->get();

        return [
            Keys::featured_movies => $featuredMovies,
            Keys::latest_movies => $latestMovies,
            Keys::genres => $genres,
        ];
    }
}
